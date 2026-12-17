package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.text.InputType;
import android.view.LayoutInflater;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import java.time.LocalDate;
import java.time.ZoneId;
import java.time.format.DateTimeFormatter;
import java.time.format.TextStyle;
import java.util.List;
import java.util.Locale;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Consumo;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.MenuDelDia;
import ar.coco.app.api.modelos.MenuResumen;
import ar.coco.app.api.modelos.MenusDelDia;
import ar.coco.app.api.modelos.PedidoCambioReceta;
import ar.coco.app.api.modelos.PedidoMotivo;
import ar.coco.app.api.modelos.PedidoSinProgramar;
import ar.coco.app.api.modelos.RecetaResumen;
import ar.coco.app.api.modelos.Turno;
import ar.coco.app.util.Formato;
import ar.coco.app.util.PermisoRedLocal;
import ar.coco.app.util.Preferencias;

/**
 * M-03 Menú de hoy (CU-03): la pantalla de trabajo de la cocina.
 *
 * Muestra una tarjeta por cada turno del día con la receta, las porciones
 * y los ingredientes escalados, cada uno con su semáforo (verde alcanza,
 * amarillo alcanza pero queda bajo el mínimo, rojo no alcanza). Desde cada
 * tarjeta se puede:
 *  - Cocinar → abre la confirmación (CU-04, ConfirmarActivity).
 *  - Cambiar menú → elegir otra receta con un motivo (CU-03 FA2).
 *  - No se cocina → marcarlo como no realizado con un motivo (CU-04 FA4).
 * Abajo, "Cocinar algo sin programar" crea y abre un menú que no estaba
 * en el calendario (CU-04 FA3).
 *
 * Todas las cuentas (escalar cantidades, semáforo, si se puede confirmar)
 * las hace el servidor; la app solo muestra lo que recibe.
 */
public class HoyActivity extends AppCompatActivity {

    private static final String ESTADO_FECHA = "fecha";

    /** Fecha "AAAA-MM-DD" para abrir otro día (por ejemplo, desde un aviso de menú sin confirmar). */
    static final String EXTRA_FECHA = "fecha";

    private Preferencias preferencias;
    private LinearLayout contenedor;
    private TextView vacio;
    private TextView textoFecha;
    private ProgressBar cargando;
    private Button botonSinProgramar;

    /** Día que se está mirando: hoy por defecto, se cambia con las flechas. */
    private LocalDate fecha = hoy();

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        if (!preferencias.hayComedor()) {
            startActivity(new Intent(this, ComedoresActivity.class));
            finish();
            return;
        }
        if (savedInstanceState != null && savedInstanceState.getString(ESTADO_FECHA) != null) {
            fecha = LocalDate.parse(savedInstanceState.getString(ESTADO_FECHA));
        } else if (getIntent().getStringExtra(EXTRA_FECHA) != null) {
            fecha = LocalDate.parse(getIntent().getStringExtra(EXTRA_FECHA));
        }

        setContentView(R.layout.activity_hoy);
        Barra.preparar(this, getString(R.string.menu_de_hoy), false);
        Barra.conComedor(this);
        Navegacion.preparar(this, R.id.navHoy);
        PermisoRedLocal.pedirSiHaceFalta(this);

        contenedor = findViewById(R.id.menus);
        vacio = findViewById(R.id.vacio);
        textoFecha = findViewById(R.id.fecha);
        cargando = findViewById(R.id.cargando);
        botonSinProgramar = findViewById(R.id.botonSinProgramar);

        findViewById(R.id.anterior).setOnClickListener(v -> moverDia(-1));
        findViewById(R.id.siguiente).setOnClickListener(v -> moverDia(1));
        botonSinProgramar.setOnClickListener(v -> elegirSinProgramar());
    }

    @Override
    protected void onSaveInstanceState(Bundle estado) {
        super.onSaveInstanceState(estado);
        estado.putString(ESTADO_FECHA, fecha.toString());
    }

    /** Al volver de confirmar se recarga, para ver el menú ya confirmado. */
    @Override
    protected void onResume() {
        super.onResume();
        if (preferencias.hayComedor()) {
            Barra.conComedor(this);
            invalidateOptionsMenu(); // vuelve a pedir el número de la campana
            cargar();
        }
    }

    private void moverDia(int dias) {
        fecha = fecha.plusDays(dias);
        cargar();
    }

    /** Pide los menús del día al servidor (GET /menu-del-dia?fecha=). */
    private void cargar() {
        textoFecha.setText(nombreDelDia(fecha));
        cargando.setVisibility(View.VISIBLE);
        ClienteApi.crear(this).menuDelDia(preferencias.comedorId(), fecha.toString())
                .enqueue(new Respuesta<MenusDelDia>(this) {
                    @Override
                    protected void exito(MenusDelDia respuesta) {
                        mostrar(respuesta.data);
                    }

                    @Override
                    protected void alTerminar() {
                        cargando.setVisibility(View.GONE);
                    }
                });
    }

    /**
     * La fecha de hoy en Buenos Aires, la misma zona horaria que usa el
     * servidor para decidir cuál es "el menú de hoy" (aunque el celular esté
     * configurado en otro país).
     */
    static LocalDate hoy() {
        return LocalDate.now(ZoneId.of("America/Argentina/Buenos_Aires"));
    }

    /** "Hoy, miércoles 16/12", "Mañana, …" o solo "Viernes 18/12". */
    static String nombreDelDia(LocalDate dia) {
        String nombre = dia.getDayOfWeek().getDisplayName(TextStyle.FULL, new Locale("es", "AR"));
        String texto = nombre + " " + dia.format(DateTimeFormatter.ofPattern("dd/MM"));
        LocalDate hoy = hoy();
        if (dia.equals(hoy)) return "Hoy, " + texto;
        if (dia.equals(hoy.plusDays(1))) return "Mañana, " + texto;
        if (dia.equals(hoy.minusDays(1))) return "Ayer, " + texto;
        return Character.toUpperCase(texto.charAt(0)) + texto.substring(1);
    }

    // ------------------------------------------------------------ Tarjetas

    private void mostrar(List<MenuDelDia> menus) {
        contenedor.removeAllViews();
        vacio.setVisibility(menus.isEmpty() ? View.VISIBLE : View.GONE);
        LayoutInflater inflador = getLayoutInflater();
        for (MenuDelDia menu : menus) {
            contenedor.addView(tarjeta(inflador, menu));
        }
        // Cocinar sin programar (FA3): solo para hoy y para quien puede confirmar.
        botonSinProgramar.setVisibility(fecha.equals(hoy()) && puedeConfirmar() ? View.VISIBLE : View.GONE);
    }

    private View tarjeta(LayoutInflater inflador, MenuDelDia menu) {
        View vista = inflador.inflate(R.layout.item_menu_hoy, contenedor, false);
        ((TextView) vista.findViewById(R.id.turno)).setText(menu.turno);
        ((TextView) vista.findViewById(R.id.receta)).setText(menu.receta);
        ((TextView) vista.findViewById(R.id.detalle)).setText(
                menu.porciones_estimadas + " porciones · " + nombreEstado(menu));

        // Aviso: por qué no se puede confirmar, o qué pasó con el menú.
        TextView aviso = vista.findViewById(R.id.aviso);
        String textoAviso = null;
        if ("no_realizado".equals(menu.estado)) {
            textoAviso = "No se cocinó: " + menu.motivo_no_realizado;
        } else if (menu.receta_original != null) {
            textoAviso = "Cambió de " + menu.receta_original + " por: " + menu.motivo_cambio;
        }
        if ("programado".equals(menu.estado) && !menu.se_puede_confirmar && menu.motivo_no_confirmable != null) {
            textoAviso = textoAviso == null ? menu.motivo_no_confirmable : textoAviso + "\n" + menu.motivo_no_confirmable;
        }
        aviso.setVisibility(textoAviso == null ? View.GONE : View.VISIBLE);
        aviso.setText(textoAviso);

        // Ingredientes: los de la receta (si está programado) o lo que se usó (si se confirmó).
        LinearLayout lista = vista.findViewById(R.id.ingredientes);
        if (menu.consumo != null) {
            mostrarConsumo(inflador, lista, menu.consumo);
        } else if (menu.ingredientes != null) {
            for (MenuDelDia.Ingrediente ingrediente : menu.ingredientes) {
                View fila = inflador.inflate(R.layout.item_ingrediente, lista, false);
                Semaforo.pintar(fila.findViewById(R.id.semaforo), ingrediente.semaforo);
                ((TextView) fila.findViewById(R.id.nombre)).setText(ingrediente.producto);
                ((TextView) fila.findViewById(R.id.cantidad)).setText(
                        Formato.cantidad(ingrediente.cantidad_teorica, ingrediente.unidad)
                                + "\nhay " + Formato.cantidad(ingrediente.stock_actual, ingrediente.unidad));
                lista.addView(fila);
            }
        }

        // Botones: solo para un menú programado y si el rol lo permite.
        boolean programado = "programado".equals(menu.estado);
        Button cocinar = vista.findViewById(R.id.botonCocinar);
        cocinar.setVisibility(programado && menu.se_puede_confirmar ? View.VISIBLE : View.GONE);
        cocinar.setOnClickListener(v -> abrirConfirmacion(menu.id));

        View secundarios = vista.findViewById(R.id.botonesSecundarios);
        // se_puede_confirmar ya tiene en cuenta el rol, la fecha (no futura, hasta 7 días atrás) y el estado.
        secundarios.setVisibility(programado && menu.se_puede_confirmar ? View.VISIBLE : View.GONE);
        vista.findViewById(R.id.botonCambiar).setOnClickListener(v -> cambiarReceta(menu));
        vista.findViewById(R.id.botonNoSeCocina).setOnClickListener(v -> marcarNoRealizado(menu));
        return vista;
    }

    /** Menú cocinado (stock descontado): muestra lo que se usó y quién lo registró. */
    private void mostrarConsumo(LayoutInflater inflador, LinearLayout lista, Consumo consumo) {
        TextView titulo = new TextView(this);
        titulo.setText(consumo.porciones_reales + " porciones cocinadas · registró "
                + consumo.confirmado_por + " (" + Formato.fechaHora(consumo.confirmado_at) + ")");
        lista.addView(titulo);
        for (Consumo.Linea linea : consumo.lineas) {
            View fila = inflador.inflate(R.layout.item_ingrediente, lista, false);
            fila.findViewById(R.id.semaforo).setVisibility(View.INVISIBLE);
            // RN-20: otro producto en lugar de un ingrediente, o uno agregado.
            String nombre = linea.producto;
            if (linea.reemplaza != null) nombre += "\n" + getString(R.string.en_lugar_de, linea.reemplaza);
            else if (linea.agregado) nombre += "\n(" + getString(R.string.agregado) + ")";
            ((TextView) fila.findViewById(R.id.nombre)).setText(nombre);
            String texto = Formato.cantidad(linea.cantidad_real, linea.unidad);
            if (!esCero(linea.cantidad_sin_stock)) {
                texto += "\nfaltaron " + Formato.cantidad(linea.cantidad_sin_stock, linea.unidad);
            }
            ((TextView) fila.findViewById(R.id.cantidad)).setText(texto);
            lista.addView(fila);
        }
    }

    private static boolean esCero(String valor) {
        return valor == null || new java.math.BigDecimal(valor).signum() == 0;
    }

    private static String nombreEstado(MenuDelDia menu) {
        if ("confirmado".equals(menu.estado)) return "Cocinado · stock descontado";
        if ("no_realizado".equals(menu.estado)) return "No se cocinó";
        return menu.sin_confirmar ? "Sin confirmar" : "Programado";
    }

    /** CU-04: confirman COCINA, MENU y ADMIN (matriz de permisos). El servidor controla igual. */
    private boolean puedeConfirmar() {
        return preferencias.tieneAlgunRol("ADMIN", "MENU", "COCINA");
    }

    private void abrirConfirmacion(long menuId) {
        Intent confirmar = new Intent(this, ConfirmarActivity.class);
        confirmar.putExtra(ConfirmarActivity.EXTRA_MENU_ID, menuId);
        startActivity(confirmar);
    }

    // ------------------------------------------------------------ Cambiar receta (FA2)

    /**
     * Pide las recetas del comedor y muestra un diálogo con la lista y el
     * motivo (obligatorio: queda en el historial y avisa al planificador).
     */
    private void cambiarReceta(MenuDelDia menu) {
        ClienteApi.crear(this).recetas(preferencias.comedorId()).enqueue(new Respuesta<Lista<RecetaResumen>>(this) {
            @Override
            protected void exito(Lista<RecetaResumen> recetas) {
                Spinner selector = selector(recetas.data);
                EditText motivo = campoTexto(getString(R.string.motivo));
                LinearLayout formulario = formulario(etiqueta(R.string.receta), selector, motivo);

                AlertDialog dialogo = new AlertDialog.Builder(HoyActivity.this)
                        .setTitle(getString(R.string.cambiar_menu) + ": " + menu.receta)
                        .setView(formulario)
                        .setPositiveButton(R.string.aceptar, null)
                        .setNegativeButton(R.string.cancelar, null)
                        .show();
                // Se reemplaza el listener del botón para que el diálogo no se
                // cierre si falta el motivo.
                dialogo.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
                    if (motivo.getText().toString().trim().isEmpty()) {
                        motivo.setError(getString(R.string.motivo_obligatorio));
                        return;
                    }
                    RecetaResumen elegida = (RecetaResumen) selector.getSelectedItem();
                    dialogo.dismiss();
                    enviarCambio(menu, elegida, motivo.getText().toString().trim());
                });
            }
        });
    }

    private void enviarCambio(MenuDelDia menu, RecetaResumen receta, String motivo) {
        ClienteApi.crear(this)
                .cambiarReceta(preferencias.comedorId(), menu.id, new PedidoCambioReceta(receta.id, motivo))
                .enqueue(new Respuesta<MenuDelDia>(this) {
                    @Override
                    protected void exito(MenuDelDia cambiado) {
                        Toast.makeText(HoyActivity.this, "Menú cambiado a " + cambiado.receta + ".", Toast.LENGTH_LONG).show();
                        cargar();
                        ofrecerNota(menu.turno + " del " + Formato.fecha(menu.fecha) + ": se cocina "
                                + cambiado.receta + " en lugar de " + menu.receta + ". Motivo: " + motivo);
                    }
                });
    }

    // ------------------------------------------------------------ No se cocina (FA4)

    private void marcarNoRealizado(MenuDelDia menu) {
        EditText motivo = campoTexto(getString(R.string.motivo));
        AlertDialog dialogo = new AlertDialog.Builder(this)
                .setTitle(getString(R.string.no_se_cocina) + ": " + menu.receta)
                .setMessage("No se descuenta nada del stock.")
                .setView(formulario(motivo))
                .setPositiveButton(R.string.aceptar, null)
                .setNegativeButton(R.string.cancelar, null)
                .show();
        dialogo.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
            if (motivo.getText().toString().trim().isEmpty()) {
                motivo.setError(getString(R.string.motivo_obligatorio));
                return;
            }
            dialogo.dismiss();
            ClienteApi.crear(this)
                    .noRealizado(preferencias.comedorId(), menu.id, new PedidoMotivo(motivo.getText().toString().trim()))
                    .enqueue(new Respuesta<MenuResumen>(this) {
                        @Override
                        protected void exito(MenuResumen resultado) {
                            cargar();
                            ofrecerNota(menu.turno + " del " + Formato.fecha(menu.fecha) + ": no se cocinó "
                                    + menu.receta + ". Motivo: " + motivo.getText().toString().trim());
                        }
                    });
        });
    }

    /**
     * CU-06 FA1: después de un cambio, pregunta "¿Querés dejar una nota al
     * equipo?" y, si dice que sí, abre el tablero de post-its con el texto
     * ya escrito (la persona lo puede cambiar antes de pegarlo). Solo lectura
     * no pega post-its, pero tampoco llega acá (no confirma menús).
     */
    private void ofrecerNota(String texto) {
        new AlertDialog.Builder(this)
                .setMessage(R.string.dejar_nota_pregunta)
                .setPositiveButton(R.string.dejar_nota, (d, b) -> startActivity(PostitsActivity.conNota(this, texto)))
                .setNegativeButton(R.string.no_gracias, null)
                .show();
    }

    // ------------------------------------------------------------ Cocinar sin programar (FA3)

    /**
     * Pide recetas y turnos (dos pedidos, uno detrás del otro) y muestra un
     * diálogo para elegir receta, turno y porciones. El servidor crea el menú
     * de hoy y la app abre directamente la confirmación.
     */
    private void elegirSinProgramar() {
        ClienteApi.crear(this).recetas(preferencias.comedorId()).enqueue(new Respuesta<Lista<RecetaResumen>>(this) {
            @Override
            protected void exito(Lista<RecetaResumen> recetas) {
                ClienteApi.crear(HoyActivity.this).turnos(preferencias.comedorId()).enqueue(new Respuesta<Lista<Turno>>(HoyActivity.this) {
                    @Override
                    protected void exito(Lista<Turno> turnos) {
                        java.util.List<Turno> activos = new java.util.ArrayList<>();
                        for (Turno turno : turnos.data) {
                            if (turno.activo) activos.add(turno);
                        }
                        dialogoSinProgramar(recetas.data, activos);
                    }
                });
            }
        });
    }

    private void dialogoSinProgramar(List<RecetaResumen> recetas, List<Turno> turnos) {
        Spinner receta = selector(recetas);
        Spinner turno = selector(turnos);
        EditText porciones = campoTexto(getString(R.string.porciones));
        porciones.setInputType(InputType.TYPE_CLASS_NUMBER);

        AlertDialog dialogo = new AlertDialog.Builder(this)
                .setTitle(R.string.cocinar_sin_programar)
                .setView(formulario(etiqueta(R.string.receta), receta, etiqueta(R.string.turno), turno, porciones))
                .setPositiveButton(R.string.aceptar, null)
                .setNegativeButton(R.string.cancelar, null)
                .show();
        dialogo.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
            int cantidad;
            try {
                cantidad = Integer.parseInt(porciones.getText().toString().trim());
            } catch (NumberFormatException e) {
                porciones.setError("Escribí cuántas porciones.");
                return;
            }
            if (receta.getSelectedItem() == null || turno.getSelectedItem() == null) return;
            dialogo.dismiss();
            PedidoSinProgramar pedido = new PedidoSinProgramar(
                    ((RecetaResumen) receta.getSelectedItem()).id, ((Turno) turno.getSelectedItem()).id, cantidad);
            ClienteApi.crear(this).cocinarSinProgramar(preferencias.comedorId(), pedido)
                    .enqueue(new Respuesta<MenuDelDia>(this) {
                        @Override
                        protected void exito(MenuDelDia nuevo) {
                            abrirConfirmacion(nuevo.id);
                        }
                    });
        });
    }

    // ------------------------------------------------------------ Ayudas para armar diálogos

    /** Lista desplegable; muestra el toString() de cada elemento (nombre de receta o turno). */
    private <T> Spinner selector(List<T> opciones) {
        Spinner selector = new Spinner(this);
        ArrayAdapter<T> adaptador = new ArrayAdapter<>(this, android.R.layout.simple_spinner_item, opciones);
        adaptador.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        selector.setAdapter(adaptador);
        return selector;
    }

    private EditText campoTexto(String pista) {
        EditText campo = new EditText(this);
        campo.setHint(pista);
        campo.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);
        return campo;
    }

    private TextView etiqueta(int texto) {
        TextView etiqueta = new TextView(this);
        etiqueta.setText(texto);
        etiqueta.setPadding(0, 16, 0, 0);
        return etiqueta;
    }

    /** Pone los campos uno debajo del otro, con margen, para usar en setView(). */
    private LinearLayout formulario(View... campos) {
        LinearLayout formulario = new LinearLayout(this);
        formulario.setOrientation(LinearLayout.VERTICAL);
        int margen = (int) (20 * getResources().getDisplayMetrics().density);
        formulario.setPadding(margen, margen / 2, margen, 0);
        for (View campo : campos) {
            formulario.addView(campo);
        }
        return formulario;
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
