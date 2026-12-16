package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.text.InputType;
import android.view.LayoutInflater;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.widget.Button;
import android.widget.CheckBox;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import com.google.android.material.card.MaterialCardView;

import java.util.ArrayList;
import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Aviso;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.PedidoAviso;
import ar.coco.app.api.modelos.PreferenciaAviso;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * M-14 Bandeja de avisos (CU-23), con el aviso manual (CU-24) y "Mis avisos" (M-16, CU-25).
 *
 * Qué hace:
 *  - Lista los avisos de la persona en el comedor elegido, primero los no
 *    leídos (el orden lo decide el servidor). De a 20, con "Ver más".
 *  - Al tocar un aviso lo marca como leído y abre lo relacionado: la ficha
 *    del producto (avisos de stock y vencimiento) o el día del menú en Hoy
 *    (cambio de menú, no se cocinó, menú sin confirmar).
 *  - "Marcar todos como leídos" y "Mis avisos" van en los tres puntitos.
 *  - "Enviar un aviso" manda un mensaje a todo el equipo. Elegir roles o
 *    personas se hace desde la web (decisión: en la app, lo más simple).
 *
 * Los avisos los genera el servidor; esta pantalla solo los muestra.
 */
public class AvisosActivity extends AppCompatActivity {

    private Preferencias preferencias;
    private LinearLayout contenedor;
    private TextView vacio;
    private ProgressBar cargando;
    private Button botonVerMas;

    /** Última página pedida; "Ver más" pide la siguiente. */
    private int pagina = 1;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        if (!preferencias.hayComedor()) {
            finish();
            return;
        }
        setContentView(R.layout.activity_avisos);
        Barra.preparar(this, getString(R.string.avisos), true);
        Barra.conComedor(this);

        contenedor = findViewById(R.id.avisos);
        vacio = findViewById(R.id.vacio);
        cargando = findViewById(R.id.cargando);
        botonVerMas = findViewById(R.id.botonVerMas);
        botonVerMas.setOnClickListener(v -> cargar(pagina + 1));

        // Mandar avisos: todos los roles menos el de solo lectura (mismo permiso que en el servidor).
        Button botonEnviar = findViewById(R.id.botonEnviar);
        if (preferencias.tieneAlgunRol("ADMIN", "COCINA", "STOCK", "MENU", "GASTOS")) {
            botonEnviar.setVisibility(View.VISIBLE);
            botonEnviar.setOnClickListener(v -> escribirAviso());
        }
    }

    /** Se recarga desde la primera página al volver (por ejemplo, de la ficha de un producto). */
    @Override
    protected void onResume() {
        super.onResume();
        if (contenedor != null) cargar(1); // null: no había comedor y la pantalla se cerró
    }

    // ------------------------------------------------------------ Bandeja

    private void cargar(int paginaPedida) {
        cargando.setVisibility(paginaPedida == 1 && contenedor.getChildCount() == 0 ? View.VISIBLE : View.GONE);
        botonVerMas.setEnabled(false);
        ClienteApi.crear(this).avisos(preferencias.comedorId(), null, paginaPedida)
                .enqueue(new Respuesta<Lista<Aviso>>(this) {
                    @Override
                    protected void exito(Lista<Aviso> lista) {
                        pagina = paginaPedida;
                        if (pagina == 1) contenedor.removeAllViews();
                        for (Aviso aviso : lista.data) contenedor.addView(tarjeta(aviso));
                        vacio.setVisibility(contenedor.getChildCount() == 0 ? View.VISIBLE : View.GONE);
                        boolean hayMas = lista.meta != null && lista.meta.pagina < lista.meta.ultima_pagina;
                        botonVerMas.setVisibility(hayMas ? View.VISIBLE : View.GONE);
                    }

                    @Override
                    protected void alTerminar() {
                        cargando.setVisibility(View.GONE);
                        botonVerMas.setEnabled(true);
                    }
                });
    }

    /** Arma la tarjeta de un aviso (layout item_aviso.xml). */
    private View tarjeta(Aviso aviso) {
        View vista = LayoutInflater.from(this).inflate(R.layout.item_aviso, contenedor, false);
        ((TextView) vista.findViewById(R.id.titulo)).setText(aviso.titulo);
        ((TextView) vista.findViewById(R.id.mensaje)).setText(aviso.mensaje);

        // Pie: cuándo, quién (o "CoCo" si fue automático) y si ya se resolvió.
        String pie = Formato.fechaHora(aviso.fecha_hora) + "  ·  " + (aviso.autor == null ? "CoCo" : aviso.autor);
        if (aviso.cerrado) pie += "  ·  Resuelto";
        ((TextView) vista.findViewById(R.id.pie)).setText(pie);

        marcarComoLeida(vista, aviso.leido);
        vista.setOnClickListener(v -> abrir(aviso, vista));
        return vista;
    }

    /** No leído: punto azul y fondo celeste. Leído: sin punto y fondo blanco. */
    private void marcarComoLeida(View vista, boolean leido) {
        vista.findViewById(R.id.punto).setVisibility(leido ? View.INVISIBLE : View.VISIBLE);
        ((MaterialCardView) vista).setCardBackgroundColor(
                ContextCompat.getColor(this, leido ? R.color.white : R.color.coco_celeste));
    }

    /**
     * Marca el aviso como leído y abre lo relacionado (CU-23 paso 3). No
     * espera la respuesta del servidor para abrir: si la marca falla, el
     * aviso simplemente sigue como no leído.
     */
    private void abrir(Aviso aviso, View vista) {
        if (!aviso.leido) {
            aviso.leido = true;
            marcarComoLeida(vista, true);
            ClienteApi.crear(this).leerAviso(preferencias.comedorId(), aviso.id).enqueue(silenciosa());
        }

        if (aviso.producto_id != null) {
            Intent ficha = new Intent(this, ProductoActivity.class);
            ficha.putExtra(ProductoActivity.EXTRA_PRODUCTO_ID, aviso.producto_id.longValue());
            startActivity(ficha);
        } else if (aviso.menu_fecha != null) {
            Intent hoy = new Intent(this, HoyActivity.class);
            hoy.putExtra(HoyActivity.EXTRA_FECHA, aviso.menu_fecha);
            startActivity(hoy);
        }
        // Los avisos manuales no abren nada: el mensaje ya está completo en la tarjeta.
    }

    private void leerTodos() {
        ClienteApi.crear(this).leerTodosLosAvisos(preferencias.comedorId())
                .enqueue(new Respuesta<Void>(this) {
                    @Override
                    protected void exito(Void nada) {
                        Toast.makeText(AvisosActivity.this, R.string.todos_leidos, Toast.LENGTH_SHORT).show();
                        cargar(1);
                    }
                });
    }

    // ------------------------------------------------------------ Aviso manual (CU-24)

    /**
     * Ventana con título y mensaje. Se valida acá solo que no estén vacíos;
     * los largos máximos (120 y 1000) los controla el servidor y, si se pasan,
     * su mensaje se muestra como cualquier otro error.
     */
    private void escribirAviso() {
        LinearLayout formulario = new LinearLayout(this);
        formulario.setOrientation(LinearLayout.VERTICAL);
        int margen = (int) (20 * getResources().getDisplayMetrics().density);
        formulario.setPadding(margen, margen / 2, margen, 0);

        TextView ayuda = new TextView(this);
        ayuda.setText(R.string.enviar_aviso_ayuda);
        ayuda.setTextColor(ContextCompat.getColor(this, R.color.coco_gris));
        formulario.addView(ayuda);

        EditText titulo = new EditText(this);
        titulo.setHint(R.string.titulo);
        titulo.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);
        formulario.addView(titulo);

        EditText mensaje = new EditText(this);
        mensaje.setHint(R.string.mensaje);
        mensaje.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_FLAG_MULTI_LINE
                | InputType.TYPE_TEXT_FLAG_CAP_SENTENCES);
        mensaje.setMinLines(3);
        formulario.addView(mensaje);

        AlertDialog ventana = new AlertDialog.Builder(this)
                .setTitle(R.string.enviar_aviso)
                .setView(formulario)
                .setPositiveButton(R.string.enviar, null) // se atiende abajo, para no cerrar si falta algo
                .setNegativeButton(R.string.cancelar, null)
                .show();

        ventana.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
            String textoTitulo = titulo.getText().toString().trim();
            String textoMensaje = mensaje.getText().toString().trim();
            if (textoTitulo.isEmpty() || textoMensaje.isEmpty()) {
                Toast.makeText(this, R.string.completar_titulo_y_mensaje, Toast.LENGTH_SHORT).show();
                return;
            }
            v.setEnabled(false); // evita mandarlo dos veces con dos toques
            ClienteApi.crear(this).enviarAviso(preferencias.comedorId(), new PedidoAviso(textoTitulo, textoMensaje))
                    .enqueue(new Respuesta<PedidoAviso.Enviado>(this) {
                        @Override
                        protected void exito(PedidoAviso.Enviado enviado) {
                            ventana.dismiss();
                            Toast.makeText(AvisosActivity.this,
                                    getString(R.string.aviso_enviado, enviado.destinatarios), Toast.LENGTH_LONG).show();
                        }

                        @Override
                        protected void alTerminar() {
                            v.setEnabled(true);
                        }
                    });
        });
    }

    // ------------------------------------------------------------ Mis avisos (M-16, CU-25)

    /** Pide las preferencias al servidor y las muestra en una ventana con casillas. */
    private void misAvisos() {
        ClienteApi.crear(this).preferenciasAvisos(preferencias.comedorId())
                .enqueue(new Respuesta<PreferenciaAviso.Lista>(this) {
                    @Override
                    protected void exito(PreferenciaAviso.Lista lista) {
                        mostrarPreferencias(lista);
                    }
                });
    }

    /**
     * Una casilla por tipo de aviso automático. Los que el administrador apagó
     * para todo el comedor se ven tildados de gris y no se pueden tocar, con
     * la explicación debajo (así la persona entiende por qué no le llegan).
     */
    private void mostrarPreferencias(PreferenciaAviso.Lista lista) {
        LinearLayout formulario = new LinearLayout(this);
        formulario.setOrientation(LinearLayout.VERTICAL);
        int margen = (int) (20 * getResources().getDisplayMetrics().density);
        formulario.setPadding(margen, margen / 2, margen, 0);

        TextView ayuda = new TextView(this);
        ayuda.setText(R.string.mis_avisos_ayuda);
        ayuda.setTextColor(ContextCompat.getColor(this, R.color.coco_gris));
        formulario.addView(ayuda);

        List<CheckBox> casillas = new ArrayList<>();
        for (PreferenciaAviso preferencia : lista.avisos) {
            CheckBox casilla = new CheckBox(this);
            if (preferencia.bloqueado_por_comedor) {
                casilla.setText(preferencia.nombre + "\n" + getString(R.string.apagado_para_el_comedor));
                casilla.setChecked(false);
                casilla.setEnabled(false);
            } else {
                casilla.setText(preferencia.nombre);
                casilla.setChecked(preferencia.activo);
            }
            casillas.add(casilla);
            formulario.addView(casilla);
        }

        new AlertDialog.Builder(this)
                .setTitle(R.string.mis_avisos)
                .setView(formulario)
                .setPositiveButton(R.string.guardar, (ventana, boton) -> {
                    // Se manda la lista completa con "activo" según cada casilla.
                    // Las bloqueadas se mandan como estaban: el servidor guarda la
                    // elección de la persona para cuando el administrador las vuelva a prender.
                    for (int i = 0; i < lista.avisos.size(); i++) {
                        PreferenciaAviso preferencia = lista.avisos.get(i);
                        if (!preferencia.bloqueado_por_comedor) preferencia.activo = casillas.get(i).isChecked();
                    }
                    guardarPreferencias(lista);
                })
                .setNegativeButton(R.string.cancelar, null)
                .show();
    }

    private void guardarPreferencias(PreferenciaAviso.Lista lista) {
        ClienteApi.crear(this).guardarPreferenciasAvisos(preferencias.comedorId(), lista)
                .enqueue(new Respuesta<PreferenciaAviso.Lista>(this) {
                    @Override
                    protected void exito(PreferenciaAviso.Lista guardadas) {
                        Toast.makeText(AvisosActivity.this, R.string.preferencias_guardadas, Toast.LENGTH_SHORT).show();
                    }
                });
    }

    // ------------------------------------------------------------ Menú de la barra

    @Override
    public boolean onCreateOptionsMenu(Menu menu) {
        getMenuInflater().inflate(R.menu.menu_avisos, menu);
        return true;
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        if (item.getItemId() == R.id.menuLeerTodos) {
            leerTodos();
            return true;
        }
        if (item.getItemId() == R.id.menuMisAvisos) {
            misAvisos();
            return true;
        }
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }

    /** Respuesta que no muestra nada: para marcar como leído sin molestar si falla. */
    private Respuesta<Void> silenciosa() {
        return new Respuesta<Void>(this) {
            @Override
            protected void exito(Void nada) {
            }

            @Override
            protected void error(ErrorApi error) {
            }
        };
    }
}
