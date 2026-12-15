package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.view.MenuItem;
import android.view.View;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.ProgressBar;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;
import com.google.gson.Gson;

import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Catalogos;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Opcion;
import ar.coco.app.api.modelos.PedidoProducto;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.api.modelos.ResultadoEscaneo;
import ar.coco.app.api.modelos.UnidadMedida;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * M-09 Alta de producto (CU-18), a mano o después de escanear (CU-19).
 *
 * Si se llega desde el escaneo, el código ya viene escrito y, si Open Food
 * Facts conocía el producto, también el nombre, la marca y la categoría
 * sugerida. La persona SIEMPRE revisa antes de guardar: los datos externos
 * pueden estar incompletos o mal (por eso el aviso arriba).
 *
 * El stock inicial (con su vencimiento) solo lo cargan STOCK y ADMIN; el rol
 * MENU puede dar de alta un producto para usarlo en una receta, pero sin stock.
 */
public class AltaProductoActivity extends AppCompatActivity {

    static final String EXTRA_CODIGO = "codigo";
    static final String EXTRA_SUGERENCIA = "sugerencia";

    private Preferencias preferencias;
    private ResultadoEscaneo.Sugerencia sugerencia;
    private boolean conStockInicial;

    private TextInputLayout campoNombre;
    private TextInputLayout campoCodigo;
    private TextInputLayout campoMinimo;
    private TextInputLayout campoInicial;
    private TextInputLayout campoVence;
    private TextInputEditText nombre;
    private TextInputEditText marca;
    private TextInputEditText codigo;
    private TextInputEditText minimo;
    private TextInputEditText inicial;
    private TextInputEditText vence;
    private Spinner categoria;
    private Spinner unidad;
    private Button botonGuardar;
    private ProgressBar cargando;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_alta_producto);
        Barra.preparar(this, getString(R.string.nuevo_producto), true);
        preferencias = new Preferencias(this);

        campoNombre = findViewById(R.id.campoNombre);
        campoCodigo = findViewById(R.id.campoCodigo);
        campoMinimo = findViewById(R.id.campoMinimo);
        campoInicial = findViewById(R.id.campoInicial);
        campoVence = findViewById(R.id.campoVence);
        nombre = findViewById(R.id.nombre);
        marca = findViewById(R.id.marca);
        codigo = findViewById(R.id.codigo);
        minimo = findViewById(R.id.minimo);
        inicial = findViewById(R.id.inicial);
        vence = findViewById(R.id.vence);
        categoria = findViewById(R.id.categoria);
        unidad = findViewById(R.id.unidad);
        botonGuardar = findViewById(R.id.botonGuardar);
        cargando = findViewById(R.id.cargando);

        SelectorFecha.enlazar(vence);
        conStockInicial = preferencias.tieneAlgunRol("ADMIN", "STOCK");
        campoInicial.setVisibility(conStockInicial ? View.VISIBLE : View.GONE);
        campoVence.setVisibility(conStockInicial ? View.VISIBLE : View.GONE);

        precargarDesdeEscaneo();
        cargarCatalogos();
        botonGuardar.setOnClickListener(v -> guardar());
    }

    /** Completa lo que se sabe por el escaneo (código y, si hay, datos de Open Food Facts). */
    private void precargarDesdeEscaneo() {
        Intent intent = getIntent();
        String codigoEscaneado = intent.getStringExtra(EXTRA_CODIGO);
        if (codigoEscaneado == null) return; // alta manual: todo vacío

        codigo.setText(codigoEscaneado);
        TextView aviso = findViewById(R.id.aviso);
        aviso.setVisibility(View.VISIBLE);

        String json = intent.getStringExtra(EXTRA_SUGERENCIA);
        if (json == null) {
            aviso.setText(R.string.sin_datos_externos);
            return;
        }

        sugerencia = new Gson().fromJson(json, ResultadoEscaneo.Sugerencia.class);
        aviso.setText(R.string.datos_open_food_facts);
        nombre.setText(sugerencia.nombre);
        marca.setText(sugerencia.marca);
        if (sugerencia.cantidad_envase != null) {
            // Ayuda para elegir la unidad: "Envase: 1 kg" (no se convierte nada solo).
            TextView envase = findViewById(R.id.envase);
            envase.setText("Envase: " + sugerencia.cantidad_envase);
            envase.setVisibility(View.VISIBLE);
        }
    }

    /** Las listas de categorías y unidades vienen del servidor (GET /catalogos). */
    private void cargarCatalogos() {
        ocupado(true);
        ClienteApi.crear(this).catalogos().enqueue(new Respuesta<Catalogos>(this) {
            @Override
            protected void exito(Catalogos catalogos) {
                llenar(categoria, catalogos.categorias_producto);
                llenar(unidad, catalogos.unidades_medida);

                // Si Open Food Facts sugirió una categoría, se deja elegida.
                if (sugerencia != null && sugerencia.categoria_id_sugerida != null) {
                    for (int i = 0; i < catalogos.categorias_producto.size(); i++) {
                        if (catalogos.categorias_producto.get(i).id == sugerencia.categoria_id_sugerida) {
                            categoria.setSelection(i);
                        }
                    }
                }
            }

            @Override
            protected void alTerminar() {
                ocupado(false);
            }
        });
    }

    /** Spinner = lista desplegable. Muestra el toString() de cada objeto. */
    private <T> void llenar(Spinner spinner, List<T> opciones) {
        ArrayAdapter<T> adaptador = new ArrayAdapter<>(this, android.R.layout.simple_spinner_item, opciones);
        adaptador.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        spinner.setAdapter(adaptador);
    }

    private void guardar() {
        campoNombre.setError(null);
        campoCodigo.setError(null);
        campoMinimo.setError(null);
        campoInicial.setError(null);
        campoVence.setError(null);

        if (categoria.getSelectedItem() == null || unidad.getSelectedItem() == null) {
            Toast.makeText(this, "Esperá a que carguen las listas.", Toast.LENGTH_SHORT).show();
            return;
        }

        PedidoProducto pedido = new PedidoProducto();
        pedido.nombre = IngresoActivity.texto(nombre);
        pedido.marca = vacioEsNulo(IngresoActivity.texto(marca));
        pedido.categoria_id = ((Opcion) categoria.getSelectedItem()).id;
        pedido.unidad_medida_id = ((UnidadMedida) unidad.getSelectedItem()).id;
        pedido.codigo_barras = vacioEsNulo(IngresoActivity.texto(codigo));
        pedido.stock_minimo = Formato.paraApi(IngresoActivity.texto(minimo));
        if (conStockInicial) {
            pedido.stock_inicial = vacioEsNulo(Formato.paraApi(IngresoActivity.texto(inicial)));
            pedido.fecha_vencimiento = SelectorFecha.valor(vence);
        }
        // Se registra de dónde salieron los datos (para el informe de uso de Open Food Facts).
        pedido.origen = sugerencia != null ? "open_food_facts" : "manual";

        ocupado(true);
        ClienteApi.crear(this).crearProducto(preferencias.comedorId(), pedido)
                .enqueue(new Respuesta<Producto>(this) {
                    @Override
                    protected void exito(Producto producto) {
                        Toast.makeText(AltaProductoActivity.this, "Producto guardado.", Toast.LENGTH_SHORT).show();
                        // Se abre la ficha del producto nuevo (por ejemplo, para cargar un ingreso).
                        Intent ficha = new Intent(AltaProductoActivity.this, ProductoActivity.class);
                        ficha.putExtra(ProductoActivity.EXTRA_PRODUCTO_ID, producto.id);
                        startActivity(ficha);
                        finish();
                    }

                    @Override
                    protected void error(ErrorApi error) {
                        boolean alguno = false;
                        alguno |= marcar(campoNombre, errorDeCampo(error, "nombre"));
                        alguno |= marcar(campoCodigo, errorDeCampo(error, "codigo_barras"));
                        alguno |= marcar(campoMinimo, errorDeCampo(error, "stock_minimo"));
                        alguno |= marcar(campoInicial, errorDeCampo(error, "stock_inicial"));
                        alguno |= marcar(campoVence, errorDeCampo(error, "fecha_vencimiento"));
                        if (!alguno) super.error(error);
                    }

                    @Override
                    protected void alTerminar() {
                        ocupado(false);
                    }
                });
    }

    /** Muestra el error debajo del campo. Devuelve true si había error. */
    private static boolean marcar(TextInputLayout campo, String mensaje) {
        campo.setError(mensaje);
        return mensaje != null;
    }

    private static String vacioEsNulo(String texto) {
        return texto == null || texto.isEmpty() ? null : texto;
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
