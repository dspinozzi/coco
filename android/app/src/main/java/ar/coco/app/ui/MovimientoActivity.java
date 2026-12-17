package ar.coco.app.ui;

import android.content.Context;
import android.content.Intent;
import android.os.Bundle;
import android.text.InputType;
import android.view.MenuItem;
import android.view.View;
import android.widget.Button;
import android.widget.ProgressBar;
import android.widget.RadioGroup;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Movimiento;
import ar.coco.app.api.modelos.PedidoMovimiento;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * M-08 Registrar movimiento (CU-20). Una sola pantalla para tres casos:
 *
 *  - INGRESO: entra mercadería. Se elige si fue compra o donación (RN-17:
 *    la donación de mercadería va al stock pero no a gastos), la cantidad y,
 *    si tiene, el vencimiento (RN-19).
 *  - MERMA: se perdió mercadería (vencida, rota…). Cantidad y motivo.
 *  - AJUSTE: después de contar, se escribe lo que HAY DE VERDAD. El servidor
 *    calcula la diferencia con lo registrado. Motivo obligatorio.
 *
 * La app no calcula stock: manda el pedido y muestra lo que contesta el
 * servidor, que controla que el stock nunca quede negativo (RN-18).
 */
public class MovimientoActivity extends AppCompatActivity {

    static final String EXTRA_TIPO = "tipo";
    static final String EXTRA_PRODUCTO_ID = "producto_id";
    static final String EXTRA_NOMBRE = "nombre";
    static final String EXTRA_STOCK = "stock";
    static final String EXTRA_ENTERA = "entera";
    /** Marca para precargar (por ejemplo, la del código recién escaneado). */
    static final String EXTRA_MARCA = "marca";

    static final String INGRESO = "ingreso";
    static final String MERMA = "merma";
    static final String AJUSTE = "ajuste";

    private String tipo;
    private long productoId;

    private RadioGroup tipoIngreso;
    private TextInputLayout campoCantidad;
    private TextInputLayout campoVence;
    private TextInputLayout campoObservacion;
    private TextInputEditText cantidad;
    private TextInputEditText vence;
    private TextInputEditText marca;
    private TextInputEditText observacion;
    private Button botonGuardar;
    private ProgressBar cargando;

    /**
     * Arma el Intent para registrar un movimiento de un producto.
     *
     * @param marca marca para precargar en un ingreso (la del código escaneado), o null.
     */
    static Intent abrir(Context desde, String tipo, Producto producto, String marca) {
        Intent movimiento = new Intent(desde, MovimientoActivity.class);
        movimiento.putExtra(EXTRA_TIPO, tipo);
        movimiento.putExtra(EXTRA_PRODUCTO_ID, producto.id);
        movimiento.putExtra(EXTRA_NOMBRE, producto.nombre);
        movimiento.putExtra(EXTRA_STOCK, Formato.cantidad(producto.stock_actual, producto.unidad.codigo));
        movimiento.putExtra(EXTRA_ENTERA, producto.unidad.entera);
        movimiento.putExtra(EXTRA_MARCA, marca);
        return movimiento;
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_movimiento);

        tipo = getIntent().getStringExtra(EXTRA_TIPO);
        productoId = getIntent().getLongExtra(EXTRA_PRODUCTO_ID, 0);

        tipoIngreso = findViewById(R.id.tipoIngreso);
        campoCantidad = findViewById(R.id.campoCantidad);
        campoVence = findViewById(R.id.campoVence);
        campoObservacion = findViewById(R.id.campoObservacion);
        cantidad = findViewById(R.id.cantidad);
        vence = findViewById(R.id.vence);
        marca = findViewById(R.id.marca);
        marca.setText(getIntent().getStringExtra(EXTRA_MARCA));
        observacion = findViewById(R.id.observacion);
        botonGuardar = findViewById(R.id.botonGuardar);
        cargando = findViewById(R.id.cargando);

        String nombre = getIntent().getStringExtra(EXTRA_NOMBRE);
        ((TextView) findViewById(R.id.stockActual)).setText(
                nombre + " · " + getString(R.string.stock_actual) + ": " + getIntent().getStringExtra(EXTRA_STOCK));

        // Productos en unidades enteras (por ejemplo "u" o "paq"): el teclado no ofrece coma.
        if (getIntent().getBooleanExtra(EXTRA_ENTERA, false)) {
            cantidad.setInputType(InputType.TYPE_CLASS_NUMBER);
        }

        SelectorFecha.enlazar(vence);
        prepararSegunTipo();
        botonGuardar.setOnClickListener(v -> guardar());
    }

    /** Muestra solo los campos que corresponden a cada caso. */
    private void prepararSegunTipo() {
        String titulo;
        boolean esIngreso = INGRESO.equals(tipo);
        tipoIngreso.setVisibility(esIngreso ? View.VISIBLE : View.GONE);
        campoVence.setVisibility(esIngreso ? View.VISIBLE : View.GONE);
        findViewById(R.id.campoMarca).setVisibility(esIngreso ? View.VISIBLE : View.GONE);

        if (AJUSTE.equals(tipo)) {
            titulo = getString(R.string.ajuste);
            campoCantidad.setHint(R.string.cantidad_contada);
            campoObservacion.setHint(R.string.observacion_obligatoria);
        } else if (MERMA.equals(tipo)) {
            titulo = getString(R.string.merma);
            campoObservacion.setHint(R.string.observacion_obligatoria);
        } else {
            titulo = getString(R.string.ingreso);
        }
        Barra.preparar(this, titulo, true);
    }

    private void guardar() {
        campoCantidad.setError(null);
        campoVence.setError(null);
        campoObservacion.setError(null);

        String escrito = IngresoActivity.texto(cantidad);
        if (escrito.isEmpty()) {
            campoCantidad.setError("Escribí la cantidad.");
            return;
        }

        // Se arma el pedido según el caso (ver MovimientoRequest en Laravel).
        PedidoMovimiento pedido = new PedidoMovimiento();
        if (INGRESO.equals(tipo)) {
            pedido.tipo = tipoIngreso.getCheckedRadioButtonId() == R.id.tipoDonacion ? "donacion" : "compra";
            pedido.cantidad = Formato.paraApi(escrito);
            pedido.fecha_vencimiento = SelectorFecha.valor(vence);
            String deQueMarca = IngresoActivity.texto(marca);
            pedido.marca = deQueMarca.isEmpty() ? null : deQueMarca;
        } else if (AJUSTE.equals(tipo)) {
            pedido.tipo = "ajuste";
            pedido.cantidad_contada = Formato.paraApi(escrito);
        } else {
            pedido.tipo = "merma";
            pedido.cantidad = Formato.paraApi(escrito);
        }
        String motivo = IngresoActivity.texto(observacion);
        pedido.observacion = motivo.isEmpty() ? null : motivo;

        ocupado(true);
        long comedor = new Preferencias(this).comedorId();
        ClienteApi.crear(this).registrarMovimiento(comedor, productoId, pedido)
                .enqueue(new Respuesta<Movimiento>(this) {
                    @Override
                    protected void exito(Movimiento movimiento) {
                        Toast.makeText(MovimientoActivity.this,
                                "Listo. Stock nuevo: " + Formato.cantidad(movimiento.saldo_resultante),
                                Toast.LENGTH_LONG).show();
                        finish(); // vuelve a la ficha, que se recarga sola
                    }

                    @Override
                    protected void error(ErrorApi error) {
                        // Cada error se muestra debajo de su campo; si no es de un campo, en un aviso.
                        String deCantidad = primero(errorDeCampo(error, "cantidad"), errorDeCampo(error, "cantidad_contada"));
                        String deVence = errorDeCampo(error, "fecha_vencimiento");
                        String deMotivo = errorDeCampo(error, "observacion");
                        if (deCantidad == null && deVence == null && deMotivo == null) {
                            super.error(error);
                            return;
                        }
                        campoCantidad.setError(deCantidad);
                        campoVence.setError(deVence);
                        campoObservacion.setError(deMotivo);
                    }

                    @Override
                    protected void alTerminar() {
                        ocupado(false);
                    }
                });
    }

    private static String primero(String a, String b) {
        return a != null ? a : b;
    }

    private void ocupado(boolean siONo) {
        cargando.setVisibility(siONo ? View.VISIBLE : View.GONE);
        botonGuardar.setEnabled(!siONo);
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
