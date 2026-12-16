package ar.coco.app.ui;

import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.view.LayoutInflater;
import android.view.MenuItem;
import android.view.View;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;

import java.util.ArrayList;
import java.util.List;
import java.util.UUID;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Consumo;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.MenuDelDia;
import ar.coco.app.api.modelos.PedidoConfirmacion;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * M-04 Confirmar lo cocinado (CU-04). Es el momento en que se descuenta el stock.
 *
 * Pasos:
 *  1. Se cargan las cantidades que pide la receta para las porciones previstas.
 *  2. Si se cocinaron otras porciones, se escribe el número y se toca
 *     "Recalcular": el servidor devuelve las cantidades para esas porciones.
 *     Las filas que la persona ya tocó a mano NO se pisan.
 *  3. Si se usó menos de algún ingrediente, se baja la cantidad (RN-20: solo
 *     hacia abajo; para usar más se suben las porciones).
 *  4. "Revisar y confirmar" muestra un resumen y recién ahí se envía.
 *
 * Idempotencia (RN-07): la pantalla genera una clave única (UUID) al abrirse
 * y la manda en cada intento. Si se corta la conexión y se reintenta, el
 * servidor reconoce la clave y no descuenta dos veces. La clave se guarda al
 * girar el celular (onSaveInstanceState) para no perderla.
 */
public class ConfirmarActivity extends AppCompatActivity {

    static final String EXTRA_MENU_ID = "menu_id";
    private static final String ESTADO_CLAVE = "clave";

    private Preferencias preferencias;
    private long menuId;
    private String clave;

    private ProgressBar cargando;
    private TextView titulo;
    private TextInputEditText campoPorciones;
    private LinearLayout contenedor;
    private Button botonConfirmar;

    /** Una fila por ingrediente, con lo necesario para armar el pedido. */
    private final List<Linea> lineas = new ArrayList<>();

    private static class Linea {
        long productoId;
        String producto;
        String unidad;
        String teorica;              // lo que pide la receta para las porciones actuales
        TextInputEditText real;      // lo que se escribió
        boolean tocada;              // true si la persona la cambió a mano
        boolean escribiendoDesdeCodigo;
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        menuId = getIntent().getLongExtra(EXTRA_MENU_ID, 0);
        clave = savedInstanceState != null && savedInstanceState.getString(ESTADO_CLAVE) != null
                ? savedInstanceState.getString(ESTADO_CLAVE)
                : UUID.randomUUID().toString();

        setContentView(R.layout.activity_confirmar);
        Barra.preparar(this, getString(R.string.confirmar_menu), true);

        cargando = findViewById(R.id.cargando);
        titulo = findViewById(R.id.titulo);
        campoPorciones = findViewById(R.id.porciones);
        contenedor = findViewById(R.id.lineas);
        botonConfirmar = findViewById(R.id.botonConfirmar);

        findViewById(R.id.botonRecalcular).setOnClickListener(v -> recalcular());
        botonConfirmar.setOnClickListener(v -> revisar());

        cargar(null);
    }

    @Override
    protected void onSaveInstanceState(Bundle estado) {
        super.onSaveInstanceState(estado);
        estado.putString(ESTADO_CLAVE, clave);
    }

    // ------------------------------------------------------------ Cargar y recalcular

    /** GET /menus/{id}?porciones=N. Con porciones null, usa las previstas. */
    private void cargar(Integer porciones) {
        cargando.setVisibility(View.VISIBLE);
        botonConfirmar.setEnabled(false);
        ClienteApi.crear(this).menu(preferencias.comedorId(), menuId, porciones)
                .enqueue(new Respuesta<MenuDelDia>(this) {
                    @Override
                    protected void exito(MenuDelDia menu) {
                        if (!menu.se_puede_confirmar) {
                            Toast.makeText(ConfirmarActivity.this, menu.motivo_no_confirmable, Toast.LENGTH_LONG).show();
                            finish();
                            return;
                        }
                        mostrar(menu);
                    }

                    @Override
                    protected void alTerminar() {
                        cargando.setVisibility(View.GONE);
                        botonConfirmar.setEnabled(true);
                    }
                });
    }

    private void recalcular() {
        Integer porciones = porcionesEscritas();
        if (porciones == null) return;
        cargar(porciones);
    }

    private Integer porcionesEscritas() {
        TextInputLayout campo = findViewById(R.id.campoPorciones);
        try {
            int porciones = Integer.parseInt(String.valueOf(campoPorciones.getText()).trim());
            if (porciones < 1) throw new NumberFormatException();
            campo.setError(null);
            return porciones;
        } catch (NumberFormatException e) {
            campo.setError("Escribí cuántas porciones se cocinaron.");
            return null;
        }
    }

    /**
     * Primera carga: arma las filas. Al recalcular: actualiza lo que pide la
     * receta y, en las filas que nadie tocó, también la cantidad real.
     */
    private void mostrar(MenuDelDia menu) {
        titulo.setText(menu.turno + ": " + menu.receta);
        campoPorciones.setText(String.valueOf(menu.porciones_calculadas));

        if (lineas.isEmpty()) {
            LayoutInflater inflador = getLayoutInflater();
            for (MenuDelDia.Ingrediente ingrediente : menu.ingredientes) {
                lineas.add(crearFila(inflador, ingrediente));
            }
        }
        for (MenuDelDia.Ingrediente ingrediente : menu.ingredientes) {
            for (Linea linea : lineas) {
                if (linea.productoId != ingrediente.producto_id) continue;
                linea.teorica = ingrediente.cantidad_teorica;
                ((TextView) ((View) linea.real.getTag()).findViewById(R.id.teorica)).setText(
                        "Receta: " + Formato.cantidad(ingrediente.cantidad_teorica, ingrediente.unidad)
                                + " · hay " + Formato.cantidad(ingrediente.stock_actual, ingrediente.unidad));
                if (!linea.tocada) {
                    linea.escribiendoDesdeCodigo = true;
                    linea.real.setText(Formato.cantidad(ingrediente.cantidad_teorica));
                    linea.escribiendoDesdeCodigo = false;
                }
            }
        }
    }

    private Linea crearFila(LayoutInflater inflador, MenuDelDia.Ingrediente ingrediente) {
        View fila = inflador.inflate(R.layout.item_linea_confirmar, contenedor, false);
        Linea linea = new Linea();
        linea.productoId = ingrediente.producto_id;
        linea.producto = ingrediente.producto;
        linea.unidad = ingrediente.unidad;
        linea.real = fila.findViewById(R.id.real);
        linea.real.setTag(fila); // para encontrar el texto "Receta: …" de la misma fila
        ((TextView) fila.findViewById(R.id.nombre)).setText(ingrediente.producto);
        ((TextInputLayout) fila.findViewById(R.id.campoReal)).setSuffixText(ingrediente.unidad);

        // Si la persona escribe, la fila queda "tocada" y Recalcular no la pisa.
        linea.real.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence s, int start, int count, int after) {
            }

            @Override
            public void onTextChanged(CharSequence s, int start, int before, int count) {
            }

            @Override
            public void afterTextChanged(Editable s) {
                if (!linea.escribiendoDesdeCodigo) linea.tocada = true;
            }
        });
        contenedor.addView(fila);
        return linea;
    }

    // ------------------------------------------------------------ Revisar y enviar

    /** Muestra el resumen de lo que se va a descontar antes de enviar. */
    private void revisar() {
        Integer porciones = porcionesEscritas();
        if (porciones == null) return;

        PedidoConfirmacion pedido = new PedidoConfirmacion();
        pedido.clave_idempotencia = clave;
        pedido.porciones_reales = porciones;
        StringBuilder resumen = new StringBuilder(porciones + " porciones.\nSe descuenta del stock:\n");
        for (Linea linea : lineas) {
            String escrito = String.valueOf(linea.real.getText()).trim();
            if (escrito.isEmpty()) escrito = "0";
            pedido.lineas.add(new PedidoConfirmacion.Linea(linea.productoId, Formato.paraApi(escrito)));
            resumen.append("\n• ").append(linea.producto).append(": ").append(escrito).append(" ").append(linea.unidad);
        }

        new AlertDialog.Builder(this)
                .setTitle(R.string.confirmar_menu)
                .setMessage(resumen.toString())
                .setPositiveButton(R.string.confirmar, (d, w) -> enviar(pedido))
                .setNegativeButton(R.string.corregir, null)
                .show();
    }

    /** POST /menus/{id}/confirmacion. 201 = confirmado; 200 = ya estaba (reintento). */
    private void enviar(PedidoConfirmacion pedido) {
        cargando.setVisibility(View.VISIBLE);
        botonConfirmar.setEnabled(false);
        ClienteApi.crear(this).confirmar(preferencias.comedorId(), menuId, pedido)
                .enqueue(new Respuesta<Consumo>(this) {
                    @Override
                    protected void exito(Consumo consumo) {
                        Toast.makeText(ConfirmarActivity.this, R.string.menu_confirmado, Toast.LENGTH_LONG).show();
                        finish(); // vuelve a Hoy, que se recarga y lo muestra confirmado
                    }

                    @Override
                    protected void error(ErrorApi error) {
                        if ("stock_insuficiente".equals(error.codigo)) {
                            // S-11: se puede confirmar igual; el stock queda en 0 y lo que
                            // faltó se guarda como "sin stock" para el informe.
                            new AlertDialog.Builder(ConfirmarActivity.this)
                                    .setTitle("No alcanza el stock")
                                    .setMessage(error.mensaje + "\n\nSi confirmás igual, el stock de esos productos queda en 0.")
                                    .setPositiveButton(R.string.confirmar_igual, (d, w) -> {
                                        pedido.confirmar_sin_stock = true;
                                        enviar(pedido);
                                    })
                                    .setNegativeButton(R.string.corregir, null)
                                    .show();
                        } else if ("sin_conexion".equals(error.codigo)) {
                            // Mismo pedido, misma clave: el servidor no descuenta dos veces.
                            new AlertDialog.Builder(ConfirmarActivity.this)
                                    .setTitle("Sin conexión")
                                    .setMessage(error.mensaje)
                                    .setPositiveButton(R.string.reintentar, (d, w) -> enviar(pedido))
                                    .setNegativeButton(R.string.cancelar, null)
                                    .show();
                        } else {
                            super.error(error);
                        }
                    }

                    @Override
                    protected void alTerminar() {
                        cargando.setVisibility(View.GONE);
                        botonConfirmar.setEnabled(true);
                    }
                });
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
