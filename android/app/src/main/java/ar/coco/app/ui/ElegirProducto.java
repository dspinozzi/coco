package ar.coco.app.ui;

import android.os.Handler;
import android.os.Looper;
import android.text.Editable;
import android.text.InputType;
import android.text.TextWatcher;
import android.widget.ArrayAdapter;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ListView;
import android.widget.TextView;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import java.util.ArrayList;
import java.util.List;
import java.util.Set;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.util.Formato;

/**
 * Ventana para elegir un producto del stock y escribir cuánto se usó.
 * La usa la confirmación de lo cocinado (M-04) para "Usé otro" y "Agregar
 * un producto" (RN-20, 17/12).
 *
 * Paso 1: lista de productos con un buscador arriba. Mientras se escribe se
 * pide al servidor la misma búsqueda de Stock (comienzo del nombre o de la
 * marca), con una pequeña espera para no hacer un pedido por cada letra.
 * Paso 2: cantidad usada, con la unidad del producto.
 *
 * Los productos de "excluir" (los que ya están en la receta o ya se
 * eligieron) no se muestran. El servidor igual vuelve a controlar todo.
 */
final class ElegirProducto {

    /** Lo que recibe la pantalla al terminar. */
    interface AlElegir {
        void elegido(Producto producto, String cantidad);
    }

    private final AppCompatActivity pantalla;
    private final long comedor;
    private final Set<Long> excluir;
    private final AlElegir alElegir;

    private final List<Producto> productos = new ArrayList<>();
    private ArrayAdapter<String> adaptador;
    private TextView vacio;
    private AlertDialog ventana;
    private final Handler espera = new Handler(Looper.getMainLooper());
    private int ultimoPedido = 0;

    private ElegirProducto(AppCompatActivity pantalla, long comedor, Set<Long> excluir, AlElegir alElegir) {
        this.pantalla = pantalla;
        this.comedor = comedor;
        this.excluir = excluir;
        this.alElegir = alElegir;
    }

    /** Abre la ventana. "titulo" dice para qué se elige ("Usé otro en lugar de Pollo"). */
    static void abrir(AppCompatActivity pantalla, long comedor, Set<Long> excluir, String titulo, AlElegir alElegir) {
        new ElegirProducto(pantalla, comedor, excluir, alElegir).mostrar(titulo);
    }

    private void mostrar(String titulo) {
        EditText buscador = new EditText(pantalla);
        buscador.setHint(R.string.buscar_producto);
        buscador.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);

        vacio = new TextView(pantalla);
        vacio.setTextColor(pantalla.getColor(R.color.coco_gris));
        vacio.setPadding(0, dp(8), 0, dp(8));

        ListView lista = new ListView(pantalla);
        adaptador = new ArrayAdapter<>(pantalla, android.R.layout.simple_list_item_1, new ArrayList<>());
        lista.setAdapter(adaptador);
        lista.setOnItemClickListener((padre, vista, posicion, id) -> {
            Producto elegido = productos.get(posicion);
            ventana.dismiss();
            pedirCantidad(elegido);
        });

        LinearLayout marco = new LinearLayout(pantalla);
        marco.setOrientation(LinearLayout.VERTICAL);
        marco.setPadding(dp(20), dp(8), dp(20), 0);
        marco.addView(buscador);
        marco.addView(vacio);
        marco.addView(lista, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, dp(320)));

        buscador.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence s, int start, int count, int after) {
            }

            @Override
            public void onTextChanged(CharSequence s, int start, int before, int count) {
            }

            @Override
            public void afterTextChanged(Editable s) {
                espera.removeCallbacksAndMessages(null);
                espera.postDelayed(() -> buscar(s.toString().trim()), 350);
            }
        });

        ventana = new AlertDialog.Builder(pantalla)
                .setTitle(titulo)
                .setView(marco)
                .setNegativeButton(R.string.cancelar, null)
                .show();
        buscar("");
    }

    /** GET /productos?buscar=… (vacío = los primeros del stock, por nombre). */
    private void buscar(String texto) {
        int pedido = ++ultimoPedido;
        ClienteApi.crear(pantalla).productos(comedor, texto.isEmpty() ? null : texto, null, 1)
                .enqueue(new Respuesta<Lista<Producto>>(pantalla) {
                    @Override
                    protected void exito(Lista<Producto> lista) {
                        if (pedido != ultimoPedido) return; // llegó tarde: ya se escribió otra cosa
                        productos.clear();
                        List<String> textos = new ArrayList<>();
                        for (Producto p : lista.data) {
                            if (!p.activo || excluir.contains(p.id)) continue;
                            productos.add(p);
                            textos.add(p.nombre + " (hay " + Formato.cantidad(p.stock_actual, p.unidad.codigo) + ")");
                        }
                        adaptador.clear();
                        adaptador.addAll(textos);
                        vacio.setText(textos.isEmpty() ? pantalla.getString(R.string.sin_productos_para_elegir) : "");
                    }
                });
    }

    /** Paso 2: cuánto se usó del producto elegido. */
    private void pedirCantidad(Producto producto) {
        EditText campo = new EditText(pantalla);
        campo.setInputType(InputType.TYPE_CLASS_NUMBER | InputType.TYPE_NUMBER_FLAG_DECIMAL);
        campo.setHint(pantalla.getString(R.string.cantidad_en, producto.unidad.codigo));
        LinearLayout marco = new LinearLayout(pantalla);
        marco.setPadding(dp(20), dp(8), dp(20), 0);
        marco.addView(campo, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT));

        AlertDialog cantidad = new AlertDialog.Builder(pantalla)
                .setTitle(pantalla.getString(R.string.cuanto_usaste_de, producto.nombre))
                .setView(marco)
                .setPositiveButton(R.string.listo, null)
                .setNegativeButton(R.string.cancelar, null)
                .show();
        // El botón se maneja a mano para no cerrar la ventana si falta la cantidad.
        cantidad.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
            String escrito = campo.getText().toString().trim();
            if (!esMayorQueCero(escrito)) {
                campo.setError(pantalla.getString(R.string.escribi_cuanto_usaste));
                return;
            }
            cantidad.dismiss();
            alElegir.elegido(producto, escrito);
        });
    }

    static boolean esMayorQueCero(String escrito) {
        try {
            return Double.parseDouble(Formato.paraApi(escrito)) > 0;
        } catch (NumberFormatException e) {
            return false;
        }
    }

    private int dp(int valor) {
        return Math.round(valor * pantalla.getResources().getDisplayMetrics().density);
    }
}
