package ar.coco.app.ui;

import android.content.Intent;
import android.text.InputType;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import com.google.gson.Gson;

import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.PedidoCodigo;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.api.modelos.ResultadoEscaneo;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * "¿Qué producto es?" (CU-19, decisión del 17/12): se pregunta al escanear un
 * código que el comedor todavía no conoce.
 *
 * Por qué: el producto es genérico ("Arroz largo fino") y cada marca es un
 * código. Si el código nuevo es otra marca de un producto que ya existe, hay
 * que ASOCIARLO a ese producto y no crear otro; si no, el stock del arroz
 * quedaría partido en dos y la receta no encontraría uno de ellos.
 *
 * La ventana muestra:
 *  - qué dice el envase (lo que sugirieron Open Food Facts o el catálogo);
 *  - los productos parecidos que mandó el servidor: tocar uno asocia el
 *    código y abre el ingreso con la marca ya escrita;
 *  - "Buscar otro producto…", por si se llama distinto;
 *  - "Es un producto nuevo": abre el alta de siempre, con los datos sugeridos.
 */
final class QueProductoEs {

    private final AppCompatActivity pantalla;
    private final ResultadoEscaneo escaneo;
    private final long comedor;
    private AlertDialog ventana;

    private QueProductoEs(AppCompatActivity pantalla, ResultadoEscaneo escaneo) {
        this.pantalla = pantalla;
        this.escaneo = escaneo;
        this.comedor = new Preferencias(pantalla).comedorId();
    }

    /** Muestra la pregunta con los parecidos que vinieron en el escaneo. */
    static void preguntar(AppCompatActivity pantalla, ResultadoEscaneo escaneo) {
        new QueProductoEs(pantalla, escaneo).mostrar(escaneo.parecidos, false);
    }

    /**
     * @param productos   opciones para elegir (pueden ser los parecidos o el resultado de una búsqueda).
     * @param deBusqueda  true si vienen de "Buscar otro producto…" (cambia el texto de ayuda).
     */
    private void mostrar(List<Producto> productos, boolean deBusqueda) {
        LinearLayout contenido = new LinearLayout(pantalla);
        contenido.setOrientation(LinearLayout.VERTICAL);
        int margen = dp(20);
        contenido.setPadding(margen, dp(8), margen, 0);

        // Lo que dice el envase, para que la persona sepa de qué se trata.
        ResultadoEscaneo.Sugerencia s = escaneo.sugerencia;
        String envase = s == null ? "Código " + escaneo.codigo_barras
                : s.nombre + (s.marca == null ? "" : " · " + s.marca) + "\nCódigo " + escaneo.codigo_barras;
        contenido.addView(texto(envase, R.color.coco_azul_oscuro, true));

        boolean hay = productos != null && !productos.isEmpty();
        int ayuda = hay ? (deBusqueda ? R.string.elegi_el_producto : R.string.es_otra_marca_de)
                : (deBusqueda ? R.string.sin_resultados : R.string.sin_parecidos);
        TextView explicacion = texto(pantalla.getString(ayuda), R.color.coco_gris, false);
        explicacion.setPadding(0, dp(8), 0, dp(4));
        contenido.addView(explicacion);

        if (hay) {
            for (Producto p : productos) {
                String marcas = p.marcas == null ? "" : " (" + p.marcas + ")";
                TextView fila = texto("• " + p.nombre + marcas + "  ·  "
                        + Formato.cantidad(p.stock_actual, p.unidad.codigo), R.color.coco_azul, true);
                fila.setPadding(0, dp(10), 0, dp(10)); // fila alta: fácil de tocar con el dedo
                fila.setOnClickListener(v -> asociar(p));
                contenido.addView(fila);
            }
        }

        TextView buscar = texto(pantalla.getString(R.string.buscar_otro_producto), R.color.coco_azul, false);
        buscar.setPadding(0, dp(10), 0, dp(10));
        buscar.setOnClickListener(v -> pedirBusqueda());
        contenido.addView(buscar);

        if (ventana != null) ventana.dismiss();
        ventana = new AlertDialog.Builder(pantalla)
                .setTitle(R.string.que_producto_es)
                .setView(contenido)
                .setPositiveButton(R.string.es_producto_nuevo, (d, b) -> abrirAlta())
                .setNegativeButton(R.string.cancelar, null)
                .show();
    }

    /** Ventana con un campo para escribir el comienzo del nombre (la misma búsqueda de Stock). */
    private void pedirBusqueda() {
        EditText campo = new EditText(pantalla);
        campo.setHint(R.string.nombre);
        campo.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);
        LinearLayout marco = new LinearLayout(pantalla);
        marco.setPadding(dp(20), dp(8), dp(20), 0);
        marco.addView(campo, new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT));

        if (ventana != null) ventana.dismiss();
        ventana = new AlertDialog.Builder(pantalla)
                .setTitle(R.string.buscar_otro_producto)
                .setView(marco)
                .setPositiveButton(R.string.buscar, (d, b) -> buscar(campo.getText().toString().trim()))
                .setNegativeButton(R.string.cancelar, null)
                .show();
    }

    private void buscar(String texto) {
        if (texto.isEmpty()) {
            mostrar(escaneo.parecidos, false);
            return;
        }
        ClienteApi.crear(pantalla).productos(comedor, texto, null, 1)
                .enqueue(new Respuesta<Lista<Producto>>(pantalla) {
                    @Override
                    protected void exito(Lista<Producto> lista) {
                        mostrar(lista.data, true);
                    }
                });
    }

    /**
     * Asocia el código al producto elegido (POST …/productos/{p}/codigos),
     * con la marca y el nombre del envase, y abre el ingreso con la marca ya
     * escrita: lo normal después de escanear es cargar lo que llegó.
     */
    private void asociar(Producto producto) {
        ResultadoEscaneo.Sugerencia s = escaneo.sugerencia;
        String marca = s == null ? null : s.marca;
        PedidoCodigo pedido = new PedidoCodigo(escaneo.codigo_barras, marca,
                s == null ? null : s.nombre, s == null ? "manual" : s.origen);

        ClienteApi.crear(pantalla).asociarCodigo(comedor, producto.id, pedido)
                .enqueue(new Respuesta<Producto.Codigo>(pantalla) {
                    @Override
                    protected void exito(Producto.Codigo codigo) {
                        if (ventana != null) ventana.dismiss();
                        Toast.makeText(pantalla, pantalla.getString(R.string.codigo_asociado, producto.nombre),
                                Toast.LENGTH_LONG).show();
                        Preferencias preferencias = new Preferencias(pantalla);
                        if (preferencias.tieneAlgunRol("ADMIN", "STOCK")) {
                            pantalla.startActivity(MovimientoActivity.abrir(pantalla, MovimientoActivity.INGRESO, producto, marca));
                        } else {
                            // MENU da de alta y asocia, pero no carga stock: se abre la ficha.
                            Intent ficha = new Intent(pantalla, ProductoActivity.class);
                            ficha.putExtra(ProductoActivity.EXTRA_PRODUCTO_ID, producto.id);
                            pantalla.startActivity(ficha);
                        }
                    }
                });
    }

    /** El alta de siempre, con el código y los datos sugeridos (si los hay). */
    private void abrirAlta() {
        Intent alta = new Intent(pantalla, AltaProductoActivity.class);
        alta.putExtra(AltaProductoActivity.EXTRA_CODIGO, escaneo.codigo_barras);
        if (escaneo.sugerencia != null) {
            // Un objeto no viaja entre pantallas: se pasa como texto JSON.
            alta.putExtra(AltaProductoActivity.EXTRA_SUGERENCIA, new Gson().toJson(escaneo.sugerencia));
        }
        pantalla.startActivity(alta);
    }

    private TextView texto(String contenido, int color, boolean negrita) {
        TextView vista = new TextView(pantalla);
        vista.setText(contenido);
        vista.setTextSize(16);
        vista.setTextColor(ContextCompat.getColor(pantalla, color));
        if (negrita) vista.setTypeface(vista.getTypeface(), android.graphics.Typeface.BOLD);
        vista.setLayoutParams(new LinearLayout.LayoutParams(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT));
        return vista;
    }

    private int dp(int valor) {
        return (int) (valor * pantalla.getResources().getDisplayMetrics().density);
    }
}
