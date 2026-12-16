package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.os.Handler;
import android.os.Looper;
import android.text.Editable;
import android.text.TextWatcher;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.google.android.material.button.MaterialButtonToggleGroup;
import com.google.android.material.floatingactionbutton.ExtendedFloatingActionButton;
import com.google.android.material.textfield.TextInputEditText;
import com.google.gson.Gson;
import com.google.mlkit.vision.barcode.common.Barcode;
import com.google.mlkit.vision.codescanner.GmsBarcodeScannerOptions;
import com.google.mlkit.vision.codescanner.GmsBarcodeScanning;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.api.modelos.ResultadoEscaneo;
import ar.coco.app.util.PermisoRedLocal;
import ar.coco.app.util.Preferencias;

/**
 * M-06 Stock (CU-21) y punto de entrada del escaneo (CU-19).
 *
 * Muestra los productos del comedor con su semáforo. Arriba se puede buscar
 * mientras se escribe: el servidor trae los productos cuyo nombre o marca
 * empiezan con lo escrito (o el código de barras). También se puede filtrar
 * "Stock bajo" o "Por vencer".
 * Abajo hay dos botones flotantes:
 *  - Escanear: abre la cámara, lee el código y pregunta al servidor qué es.
 *  - Nuevo producto: alta manual, sin escanear.
 *
 * La lista se pide de a páginas (20 productos): al llegar al final se pide
 * la siguiente. Así la app anda bien aunque el comedor tenga muchos productos.
 */
public class StockActivity extends AppCompatActivity {

    /** Espera antes de buscar mientras se escribe, para no pedir una vez por letra. */
    private static final long ESPERA_BUSQUEDA_MS = 300;

    private Preferencias preferencias;
    private ProductoAdapter adaptador;
    private ProgressBar cargando;
    private TextView vacio;
    private TextInputEditText buscar;

    private String filtro = null;      // null = todos; "stock_bajo"; "por_vencer"
    private int pagina = 1;
    private int ultimaPagina = 1;
    private boolean pidiendo = false;
    private boolean yaCargo = false;

    private final Handler espera = new Handler(Looper.getMainLooper());
    private final Runnable buscarAhora = () -> cargar(1);

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        if (!preferencias.hayComedor()) { // no debería pasar, pero por las dudas
            startActivity(new Intent(this, ComedoresActivity.class));
            finish();
            return;
        }

        setContentView(R.layout.activity_stock);
        Barra.preparar(this, getString(R.string.stock), false);
        Barra.conComedor(this);
        Navegacion.preparar(this, R.id.navStock);
        // Por si la sesión venía abierta y no se pasó por la pantalla de ingreso.
        PermisoRedLocal.pedirSiHaceFalta(this);

        cargando = findViewById(R.id.cargando);
        vacio = findViewById(R.id.vacio);
        buscar = findViewById(R.id.buscar);

        RecyclerView lista = findViewById(R.id.lista);
        LinearLayoutManager disposicion = new LinearLayoutManager(this);
        lista.setLayoutManager(disposicion);
        adaptador = new ProductoAdapter(this::abrirProducto);
        lista.setAdapter(adaptador);

        // Paginado: cuando se ve la última fila, se pide la página siguiente.
        lista.addOnScrollListener(new RecyclerView.OnScrollListener() {
            @Override
            public void onScrolled(@NonNull RecyclerView rv, int dx, int dy) {
                boolean alFinal = disposicion.findLastVisibleItemPosition() >= adaptador.getItemCount() - 1;
                if (dy > 0 && alFinal && !pidiendo && pagina < ultimaPagina) {
                    cargar(pagina + 1);
                }
            }
        });

        buscar.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence s, int start, int count, int after) {
            }

            @Override
            public void onTextChanged(CharSequence s, int start, int before, int count) {
            }

            @Override
            public void afterTextChanged(Editable s) {
                espera.removeCallbacks(buscarAhora);
                espera.postDelayed(buscarAhora, ESPERA_BUSQUEDA_MS);
            }
        });

        MaterialButtonToggleGroup filtros = findViewById(R.id.filtros);
        filtros.addOnButtonCheckedListener((grupo, boton, marcado) -> {
            if (!marcado) return;
            if (boton == R.id.filtroBajo) filtro = "stock_bajo";
            else if (boton == R.id.filtroVencer) filtro = "por_vencer";
            else filtro = null;
            cargar(1);
        });

        // Los botones se muestran según el rol en ESTE comedor (matriz de
        // permisos del cap. 6). Es solo comodidad: el servidor controla igual.
        ExtendedFloatingActionButton botonEscanear = findViewById(R.id.botonEscanear);
        ExtendedFloatingActionButton botonNuevo = findViewById(R.id.botonNuevo);
        botonEscanear.setOnClickListener(v -> escanear());
        botonNuevo.setVisibility(puedeDarDeAlta() ? View.VISIBLE : View.GONE);
        botonNuevo.setOnClickListener(v -> startActivity(new Intent(this, AltaProductoActivity.class)));
    }

    /**
     * Se llama cada vez que la pantalla vuelve a verse (por ejemplo, después
     * de registrar un ingreso). Se recarga para mostrar el stock actualizado.
     */
    @Override
    protected void onResume() {
        super.onResume();
        if (preferencias.hayComedor()) {
            Barra.conComedor(this);
            invalidateOptionsMenu(); // vuelve a pedir el número de la campana
            cargar(1);
        }
    }

    private void cargar(int paginaPedida) {
        pidiendo = true;
        cargando.setVisibility(yaCargo ? View.GONE : View.VISIBLE);
        String texto = buscar.getText() == null ? "" : buscar.getText().toString().trim();

        ClienteApi.crear(this)
                .productos(preferencias.comedorId(), texto.isEmpty() ? null : texto, filtro, paginaPedida)
                .enqueue(new Respuesta<Lista<Producto>>(this) {
                    @Override
                    protected void exito(Lista<Producto> lista) {
                        yaCargo = true;
                        pagina = lista.meta.pagina;
                        ultimaPagina = lista.meta.ultima_pagina;
                        adaptador.mostrar(lista.data, paginaPedida > 1);
                        vacio.setVisibility(adaptador.getItemCount() == 0 ? View.VISIBLE : View.GONE);
                    }

                    @Override
                    protected void alTerminar() {
                        pidiendo = false;
                        cargando.setVisibility(View.GONE);
                    }
                });
    }

    private void abrirProducto(Producto producto) {
        Intent ficha = new Intent(this, ProductoActivity.class);
        ficha.putExtra(ProductoActivity.EXTRA_PRODUCTO_ID, producto.id);
        startActivity(ficha);
    }

    // ------------------------------------------------------------ Escaneo (CU-19)

    /**
     * Abre el lector de códigos de Google (Google code scanner, parte de ML Kit).
     *
     * Ventajas frente a programar la cámara a mano (CameraX):
     *  - la pantalla de la cámara la dibuja Google Play Services;
     *  - la app NO necesita el permiso de cámara (la foto no pasa por CoCo);
     *  - funciona sin internet (el modelo de lectura se descarga una vez).
     * Solo se aceptan los formatos de productos de almacén.
     */
    private void escanear() {
        GmsBarcodeScannerOptions opciones = new GmsBarcodeScannerOptions.Builder()
                .setBarcodeFormats(
                        Barcode.FORMAT_EAN_13, Barcode.FORMAT_EAN_8,
                        Barcode.FORMAT_UPC_A, Barcode.FORMAT_UPC_E,
                        Barcode.FORMAT_ITF)
                .enableAutoZoom()
                .build();

        GmsBarcodeScanning.getClient(this, opciones)
                .startScan()
                .addOnSuccessListener(codigo -> buscarCodigo(codigo.getRawValue()))
                // Cancelar (botón atrás) no es un error: no se muestra nada.
                .addOnFailureListener(problema -> Toast.makeText(this,
                        "No se pudo abrir el lector: " + problema.getMessage(), Toast.LENGTH_LONG).show());
    }

    /**
     * Pregunta al servidor qué es el código (GET /escaneos/{codigo}):
     *  - "comedor": el producto ya existe → se abre su ficha (para cargar un ingreso).
     *  - "open_food_facts": no existe, pero hay datos sugeridos → alta precargada.
     *  - "ninguno": no se sabe qué es → alta con solo el código.
     */
    private void buscarCodigo(String codigo) {
        if (codigo == null || !codigo.matches("[0-9]{8,14}")) {
            Toast.makeText(this, "Ese código no es de un producto (" + codigo + ").", Toast.LENGTH_LONG).show();
            return;
        }

        Toast.makeText(this, R.string.buscando_codigo, Toast.LENGTH_SHORT).show();
        ClienteApi.crear(this).escanear(preferencias.comedorId(), codigo)
                .enqueue(new Respuesta<ResultadoEscaneo>(this) {
                    @Override
                    protected void exito(ResultadoEscaneo resultado) {
                        if ("comedor".equals(resultado.encontrado_en) && resultado.producto != null) {
                            abrirProducto(resultado.producto);
                        } else if (puedeDarDeAlta()) {
                            Intent alta = new Intent(StockActivity.this, AltaProductoActivity.class);
                            alta.putExtra(AltaProductoActivity.EXTRA_CODIGO, codigo);
                            if (resultado.sugerencia != null) {
                                // Un objeto no viaja entre pantallas: se pasa como texto JSON.
                                alta.putExtra(AltaProductoActivity.EXTRA_SUGERENCIA,
                                        new Gson().toJson(resultado.sugerencia));
                            }
                            startActivity(alta);
                        } else {
                            Toast.makeText(StockActivity.this,
                                    "Ese producto no está en el stock del comedor.", Toast.LENGTH_LONG).show();
                        }
                    }
                });
    }

    /** CU-18: dan de alta productos ADMIN, STOCK y MENU (este último sin stock inicial). */
    private boolean puedeDarDeAlta() {
        return preferencias.tieneAlgunRol("ADMIN", "STOCK", "MENU");
    }

    // ------------------------------------------------------------ Menú de la barra

    @Override
    public boolean onCreateOptionsMenu(Menu menu) {
        getMenuInflater().inflate(R.menu.menu_principal, menu);
        Barra.campana(this, menu);
        return true;
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
