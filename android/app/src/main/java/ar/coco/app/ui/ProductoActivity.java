package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.MenuItem;
import android.view.View;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import ar.coco.app.R;
import ar.coco.app.api.ApiCoco;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.Movimiento;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * M-07 Ficha del producto (CU-21) con su historial de movimientos.
 *
 * Desde acá quien tiene rol STOCK o ADMIN registra un ingreso, una merma o
 * un ajuste (CU-20). El historial muestra cada movimiento con el saldo que
 * dejó, quién lo hizo y cuándo (RN-18: los movimientos no se borran).
 */
public class ProductoActivity extends AppCompatActivity {

    static final String EXTRA_PRODUCTO_ID = "producto_id";

    private Preferencias preferencias;
    private long productoId;
    private Producto producto;

    private TextView detalle;
    private View semaforo;
    private TextView stock;
    private TextView minimo;
    private TextView vence;
    private LinearLayout historial;
    private ProgressBar cargando;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_producto);
        Barra.preparar(this, "", true);
        preferencias = new Preferencias(this);
        productoId = getIntent().getLongExtra(EXTRA_PRODUCTO_ID, 0);

        detalle = findViewById(R.id.detalle);
        semaforo = findViewById(R.id.semaforo);
        stock = findViewById(R.id.stock);
        minimo = findViewById(R.id.minimo);
        vence = findViewById(R.id.vence);
        historial = findViewById(R.id.historial);
        cargando = findViewById(R.id.cargando);

        boolean puedeMover = preferencias.tieneAlgunRol("ADMIN", "STOCK");
        findViewById(R.id.botones).setVisibility(puedeMover ? View.VISIBLE : View.GONE);
        findViewById(R.id.botonIngreso).setOnClickListener(v -> registrar(MovimientoActivity.INGRESO));
        findViewById(R.id.botonMerma).setOnClickListener(v -> registrar(MovimientoActivity.MERMA));
        findViewById(R.id.botonAjuste).setOnClickListener(v -> registrar(MovimientoActivity.AJUSTE));
    }

    /** Se recarga al volver de registrar un movimiento, para ver el stock nuevo. */
    @Override
    protected void onResume() {
        super.onResume();
        cargar();
    }

    private void cargar() {
        ApiCoco api = ClienteApi.crear(this);
        long comedor = preferencias.comedorId();

        api.producto(comedor, productoId).enqueue(new Respuesta<Producto>(this) {
            @Override
            protected void exito(Producto datos) {
                producto = datos;
                mostrarProducto();
            }
        });

        cargando.setVisibility(View.VISIBLE);
        api.movimientos(comedor, productoId).enqueue(new Respuesta<Lista<Movimiento>>(this) {
            @Override
            protected void exito(Lista<Movimiento> lista) {
                mostrarHistorial(lista);
            }

            @Override
            protected void alTerminar() {
                cargando.setVisibility(View.GONE);
            }
        });
    }

    private void mostrarProducto() {
        if (getSupportActionBar() != null) getSupportActionBar().setTitle(producto.nombre);

        String linea = producto.categoria.nombre;
        if (producto.marca != null) linea = producto.marca + " · " + linea;
        if (producto.codigo_barras != null) linea += " · código " + producto.codigo_barras;
        detalle.setText(linea);

        String unidad = producto.unidad.codigo;
        stock.setText(Formato.cantidad(producto.stock_actual, unidad));
        Semaforo.pintar(semaforo, producto.indicador);
        minimo.setText("Mínimo: " + Formato.cantidad(producto.stock_minimo, unidad));

        if (producto.fecha_vencimiento != null) {
            vence.setVisibility(View.VISIBLE);
            vence.setText("Vence: " + Formato.fecha(producto.fecha_vencimiento)
                    + (producto.por_vencer ? " (¡por vencer!)" : ""));
        } else {
            vence.setVisibility(View.GONE);
        }
    }

    /**
     * El historial se arma "a mano" (una vista por movimiento dentro de un
     * LinearLayout) porque está dentro de un ScrollView junto con la ficha.
     * La API devuelve los últimos movimientos primero.
     */
    private void mostrarHistorial(Lista<Movimiento> lista) {
        historial.removeAllViews();
        LayoutInflater inflador = LayoutInflater.from(this);

        if (lista.data.isEmpty()) {
            TextView vacio = new TextView(this);
            vacio.setText(R.string.sin_movimientos);
            historial.addView(vacio);
            return;
        }

        for (Movimiento m : lista.data) {
            View fila = inflador.inflate(R.layout.item_movimiento, historial, false);
            ((TextView) fila.findViewById(R.id.tipo)).setText(Formato.nombreDeMovimiento(m.tipo));

            // Las salidas vienen con signo menos; a las entradas se les agrega "+".
            String cantidad = Formato.cantidad(m.cantidad);
            if (!cantidad.startsWith("-")) cantidad = "+" + cantidad;
            ((TextView) fila.findViewById(R.id.cantidad)).setText(cantidad);

            String texto = Formato.fechaHora(m.fecha_hora) + " · " + m.usuario
                    + " · saldo " + Formato.cantidad(m.saldo_resultante);
            if (m.observacion != null) texto += "\n" + m.observacion;
            ((TextView) fila.findViewById(R.id.detalle)).setText(texto);

            historial.addView(fila);
        }
    }

    private void registrar(String tipo) {
        if (producto == null) return; // todavía no cargó
        Intent movimiento = new Intent(this, MovimientoActivity.class);
        movimiento.putExtra(MovimientoActivity.EXTRA_TIPO, tipo);
        movimiento.putExtra(MovimientoActivity.EXTRA_PRODUCTO_ID, producto.id);
        movimiento.putExtra(MovimientoActivity.EXTRA_NOMBRE, producto.nombre);
        movimiento.putExtra(MovimientoActivity.EXTRA_STOCK,
                Formato.cantidad(producto.stock_actual, producto.unidad.codigo));
        movimiento.putExtra(MovimientoActivity.EXTRA_ENTERA, producto.unidad.entera);
        startActivity(movimiento);
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
