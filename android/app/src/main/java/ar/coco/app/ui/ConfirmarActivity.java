package ar.coco.app.ui;

import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.view.LayoutInflater;
import android.view.MenuItem;
import android.view.View;
import android.widget.Button;
import android.widget.CheckBox;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;

import java.util.ArrayList;
import java.util.HashSet;
import java.util.List;
import java.util.Locale;
import java.util.Set;
import java.util.UUID;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Consumo;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.MenuDelDia;
import ar.coco.app.api.modelos.PedidoConfirmacion;
import ar.coco.app.api.modelos.Producto;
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
 *  4. "Usé otro" (en cada ingrediente) y "Agregar un producto" suman
 *     productos que la receta no tenía (RN-20, 17/12). Al elegir "Usé otro",
 *     si la cantidad del ingrediente no se tocó, pasa a 0 (se reemplazó
 *     todo); si se usó un poco, se escribe. La receta no cambia.
 *  5. Opcional: "Guardar lo que cociné como receta nueva", con un nombre
 *     propuesto ("Arroz con pollo" → "Arroz con carne").
 *  6. "Revisar y confirmar" muestra un resumen y recién ahí se envía.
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
    private CheckBox guardarReceta;
    private TextInputLayout campoNombreReceta;
    private TextInputEditText nombreReceta;
    private String nombreDeLaReceta = "";
    private boolean nombreTocado;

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
        View fila;
    }

    /** Un producto que la receta no tenía: reemplazo ("Usé otro") o agregado. */
    private static class Extra {
        long productoId;
        String producto;
        String unidad;
        Linea reemplaza;             // null = agregado
        TextInputEditText real;
        View fila;
    }

    private final List<Extra> extras = new ArrayList<>();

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

        guardarReceta = findViewById(R.id.guardarReceta);
        campoNombreReceta = findViewById(R.id.campoNombreReceta);
        nombreReceta = findViewById(R.id.nombreReceta);

        findViewById(R.id.botonRecalcular).setOnClickListener(v -> recalcular());
        findViewById(R.id.botonAgregar).setOnClickListener(v -> elegir(null));
        botonConfirmar.setOnClickListener(v -> revisar());
        guardarReceta.setOnCheckedChangeListener((boton, marcada) -> {
            campoNombreReceta.setVisibility(marcada ? View.VISIBLE : View.GONE);
            if (marcada && !nombreTocado) nombreReceta.setText(nombreSugerido());
        });
        nombreReceta.setOnKeyListener((v, codigo, evento) -> {
            nombreTocado = true;
            return false;
        });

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
        nombreDeLaReceta = menu.receta;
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
        linea.fila = fila;
        linea.real.setTag(fila); // para encontrar el texto "Receta: …" de la misma fila
        fila.findViewById(R.id.usarOtro).setOnClickListener(v -> elegir(linea));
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

    // ------------------------------------------------------------ Usé otro / Agregar (RN-20)

    /** Abre la lista de productos. "reemplaza" es el ingrediente de "Usé otro", o null para agregar. */
    private void elegir(Linea reemplaza) {
        // No se ofrecen los ingredientes de la receta ni los ya elegidos.
        Set<Long> excluir = new HashSet<>();
        for (Linea l : lineas) excluir.add(l.productoId);
        for (Extra e : extras) excluir.add(e.productoId);
        String titulo = reemplaza == null
                ? getString(R.string.agregar_producto_titulo)
                : getString(R.string.usar_otro_en_lugar_de, reemplaza.producto);
        ElegirProducto.abrir(this, preferencias.comedorId(), excluir, titulo,
                (producto, cantidad) -> agregarExtra(producto, cantidad, reemplaza));
    }

    /** Agrega la fila del producto elegido: debajo del ingrediente que reemplaza, o al final. */
    private void agregarExtra(Producto producto, String cantidad, Linea reemplaza) {
        View fila = getLayoutInflater().inflate(R.layout.item_linea_confirmar, contenedor, false);
        Extra extra = new Extra();
        extra.productoId = producto.id;
        extra.producto = producto.nombre;
        extra.unidad = producto.unidad.codigo;
        extra.reemplaza = reemplaza;
        extra.real = fila.findViewById(R.id.real);
        extra.fila = fila;
        extra.real.setText(cantidad);

        ((TextView) fila.findViewById(R.id.nombre)).setText(producto.nombre);
        String detalle = reemplaza == null ? getString(R.string.agregado) : getString(R.string.en_lugar_de, reemplaza.producto);
        ((TextView) fila.findViewById(R.id.teorica)).setText(
                detalle + " · hay " + Formato.cantidad(producto.stock_actual, producto.unidad.codigo));
        ((TextInputLayout) fila.findViewById(R.id.campoReal)).setSuffixText(producto.unidad.codigo);
        fila.findViewById(R.id.usarOtro).setVisibility(View.GONE);
        View quitar = fila.findViewById(R.id.quitar);
        quitar.setVisibility(View.VISIBLE);
        quitar.setOnClickListener(v -> {
            extras.remove(extra);
            contenedor.removeView(fila);
        });
        // Sangría para que se vea que "cuelga" del ingrediente que reemplaza.
        if (reemplaza != null) fila.setPadding(dp(16), fila.getPaddingTop(), 0, fila.getPaddingBottom());

        int posicion = reemplaza == null ? contenedor.getChildCount() : posicionDespuesDe(reemplaza);
        contenedor.addView(fila, posicion);
        extras.add(extra);

        // Se reemplazó todo, salvo que la persona ya haya escrito otra cantidad.
        if (reemplaza != null && !reemplaza.tocada) {
            reemplaza.real.setText("0");
        }
    }

    /** Lugar en la lista justo después del ingrediente y de sus reemplazos anteriores. */
    private int posicionDespuesDe(Linea linea) {
        int posicion = contenedor.indexOfChild(linea.fila) + 1;
        for (Extra e : extras) {
            if (e.reemplaza == linea) posicion = Math.max(posicion, contenedor.indexOfChild(e.fila) + 1);
        }
        return posicion;
    }

    /**
     * Nombre propuesto para la receta nueva: si un reemplazo aparece en el
     * nombre se cambia ("Arroz con pollo" → "Arroz con carne"); si no, "(variante)".
     */
    private String nombreSugerido() {
        for (Extra e : extras) {
            if (e.reemplaza == null) continue;
            String viejo = e.reemplaza.producto.toLowerCase(Locale.ROOT);
            int donde = nombreDeLaReceta.toLowerCase(Locale.ROOT).indexOf(viejo);
            if (donde >= 0) {
                return nombreDeLaReceta.substring(0, donde) + e.producto.toLowerCase(Locale.ROOT)
                        + nombreDeLaReceta.substring(donde + viejo.length());
            }
        }
        return nombreDeLaReceta + " (variante)";
    }

    private int dp(int valor) {
        return Math.round(valor * getResources().getDisplayMetrics().density);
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
        for (Extra extra : extras) {
            String escrito = String.valueOf(extra.real.getText()).trim();
            if (!ElegirProducto.esMayorQueCero(escrito)) {
                extra.real.setError(getString(R.string.escribi_cuanto_usaste));
                return;
            }
            pedido.lineas.add(new PedidoConfirmacion.Linea(extra.productoId, Formato.paraApi(escrito),
                    extra.reemplaza == null ? null : extra.reemplaza.productoId));
            resumen.append("\n• ").append(extra.producto).append(": ").append(escrito).append(" ").append(extra.unidad)
                    .append(" (").append(extra.reemplaza == null ? getString(R.string.agregado)
                            : getString(R.string.en_lugar_de, extra.reemplaza.producto)).append(")");
        }
        if (!extras.isEmpty()) resumen.append("\n\n").append(getString(R.string.receta_no_cambia));

        if (guardarReceta.isChecked()) {
            String nombre = String.valueOf(nombreReceta.getText()).trim();
            if (nombre.isEmpty()) {
                campoNombreReceta.setError(getString(R.string.nombre_receta_nueva));
                return;
            }
            campoNombreReceta.setError(null);
            pedido.guardar_como_receta = nombre;
            resumen.append("\n\nSe guarda como receta nueva: ").append(nombre);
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
                        String mensaje = getString(R.string.menu_confirmado);
                        if (consumo.receta_nueva != null) {
                            mensaje += " Se guardó la receta \"" + consumo.receta_nueva.nombre + "\".";
                        }
                        Toast.makeText(ConfirmarActivity.this, mensaje, Toast.LENGTH_LONG).show();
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
