package ar.coco.app.ui;

import android.content.Context;
import android.content.Intent;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.RadioGroup;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import com.google.android.material.card.MaterialCardView;
import com.google.android.material.textfield.TextInputLayout;

import java.util.ArrayList;
import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.PedidoPostit;
import ar.coco.app.api.modelos.Postit;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;

/**
 * M-15 Tablero de post-its (CU-26).
 *
 * Qué hace:
 *  - Muestra los post-its vigentes que le tocan a la persona (para todos,
 *    para alguno de sus roles o escritos por ella; el servidor decide).
 *  - "Nuevo post-it" abre un formulario corto: texto, color, para quién y
 *    "mostrar hasta". No lo ve el rol de solo lectura.
 *  - "Sacar del tablero" aparece solo en los que la persona puede sacar
 *    (los suyos o, si es administradora, todos).
 *
 * Si se abre con EXTRA_TEXTO (por ejemplo desde Hoy, después de "No se
 * cocina"), el formulario aparece solo con ese texto (CU-06 FA1).
 */
public class PostitsActivity extends AppCompatActivity {

    /** Texto para precargar el formulario (nota al equipo de CU-06 FA1). */
    static final String EXTRA_TEXTO = "texto";

    /** Colores en el orden de los botones del formulario y su valor para la API. */
    private static final String[] COLORES = {"amarillo", "verde", "rosa", "celeste"};
    private static final int[] BOTONES_COLOR = {R.id.colorAmarillo, R.id.colorVerde, R.id.colorRosa, R.id.colorCeleste};

    private Preferencias preferencias;
    private LinearLayout contenedor;
    private TextView vacio;
    private ProgressBar cargando;

    /** Abre el tablero con el formulario listo y el texto escrito. */
    static Intent conNota(Context desde, String texto) {
        Intent tablero = new Intent(desde, PostitsActivity.class);
        tablero.putExtra(EXTRA_TEXTO, texto);
        return tablero;
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        if (!preferencias.hayComedor()) {
            finish();
            return;
        }
        setContentView(R.layout.activity_postits);
        Barra.preparar(this, getString(R.string.postits), true);
        Barra.conComedor(this);

        contenedor = findViewById(R.id.postits);
        vacio = findViewById(R.id.vacio);
        cargando = findViewById(R.id.cargando);

        // Pegar: todos los roles menos el de solo lectura (mismo permiso que en el servidor).
        boolean puedePegar = preferencias.tieneAlgunRol("ADMIN", "COCINA", "STOCK", "MENU", "GASTOS");
        if (puedePegar) {
            Button nuevo = findViewById(R.id.botonNuevo);
            nuevo.setVisibility(View.VISIBLE);
            nuevo.setOnClickListener(v -> escribir(null));
        }

        // Llega desde una nota al equipo: abre el formulario una sola vez
        // (savedInstanceState != null significa que la pantalla solo se rotó).
        String nota = getIntent().getStringExtra(EXTRA_TEXTO);
        if (puedePegar && nota != null && savedInstanceState == null) {
            escribir(nota);
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        if (contenedor != null) cargar();
    }

    // ------------------------------------------------------------ Tablero

    private void cargar() {
        cargando.setVisibility(contenedor.getChildCount() == 0 ? View.VISIBLE : View.GONE);
        ClienteApi.crear(this).postits(preferencias.comedorId()).enqueue(new Respuesta<Lista<Postit>>(this) {
            @Override
            protected void exito(Lista<Postit> lista) {
                contenedor.removeAllViews();
                for (Postit postit : lista.data) contenedor.addView(tarjeta(postit));
                vacio.setVisibility(lista.data.isEmpty() ? View.VISIBLE : View.GONE);
            }

            @Override
            protected void alTerminar() {
                cargando.setVisibility(View.GONE);
            }
        });
    }

    /** Arma la tarjeta de un post-it (layout item_postit.xml) con su color. */
    private View tarjeta(Postit postit) {
        View vista = LayoutInflater.from(this).inflate(R.layout.item_postit, contenedor, false);
        ((MaterialCardView) vista).setCardBackgroundColor(ContextCompat.getColor(this, colorDe(postit.color)));
        ((TextView) vista.findViewById(R.id.texto)).setText(postit.texto);

        // Pie: quién y cuándo; y, si corresponde, para qué rol y hasta qué día.
        StringBuilder pie = new StringBuilder(postit.autor + "  ·  " + Formato.fechaHora(postit.fecha_hora));
        if (postit.rol_destino_nombre != null) pie.append("\nPara: ").append(postit.rol_destino_nombre);
        if (postit.vence_el != null) pie.append("\nHasta el ").append(Formato.fecha(postit.vence_el));
        ((TextView) vista.findViewById(R.id.pie)).setText(pie);

        if (postit.puedo_archivar) {
            Button sacar = vista.findViewById(R.id.botonSacar);
            sacar.setVisibility(View.VISIBLE);
            sacar.setOnClickListener(v -> sacar(postit, sacar));
        }
        return vista;
    }

    private static int colorDe(String color) {
        if ("verde".equals(color)) return R.color.postit_verde;
        if ("rosa".equals(color)) return R.color.postit_rosa;
        if ("celeste".equals(color)) return R.color.postit_celeste;
        return R.color.postit_amarillo;
    }

    /** "Sacar del tablero" (CU-26 FA1): el servidor lo archiva y se recarga la lista. */
    private void sacar(Postit postit, Button boton) {
        boton.setEnabled(false);
        ClienteApi.crear(this).sacarPostit(preferencias.comedorId(), postit.id).enqueue(new Respuesta<Void>(this) {
            @Override
            protected void exito(Void nada) {
                cargar();
            }

            @Override
            protected void alTerminar() {
                boton.setEnabled(true);
            }
        });
    }

    // ------------------------------------------------------------ Nuevo post-it

    /**
     * Formulario en una ventana (layout dialogo_postit.xml). El botón
     * "Pegar" se atiende aparte para que la ventana no se cierre si falta
     * el texto o el servidor contesta con un error.
     */
    private void escribir(String textoInicial) {
        View formulario = LayoutInflater.from(this).inflate(R.layout.dialogo_postit, null);
        TextInputLayout campoTexto = formulario.findViewById(R.id.campoTexto);
        EditText texto = formulario.findViewById(R.id.texto);
        RadioGroup color = formulario.findViewById(R.id.color);
        Spinner paraQuien = formulario.findViewById(R.id.paraQuien);
        TextInputLayout campoHasta = formulario.findViewById(R.id.campoHasta);
        EditText hasta = formulario.findViewById(R.id.hasta);
        if (textoInicial != null) texto.setText(textoInicial);
        SelectorFecha.enlazar(hasta);

        // "Para quién": primero "Todo el comedor" (código null) y después cada rol.
        String[][] roles = Roles.todos();
        List<String> nombres = new ArrayList<>();
        nombres.add(getString(R.string.todo_el_comedor));
        for (String[] rol : roles) nombres.add(rol[1]);
        ArrayAdapter<String> adaptador = new ArrayAdapter<>(this, android.R.layout.simple_spinner_item, nombres);
        adaptador.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
        paraQuien.setAdapter(adaptador);

        AlertDialog ventana = new AlertDialog.Builder(this)
                .setTitle(R.string.nuevo_postit)
                .setView(formulario)
                .setPositiveButton(R.string.pegar, null)
                .setNegativeButton(R.string.cancelar, null)
                .show();

        ventana.getButton(AlertDialog.BUTTON_POSITIVE).setOnClickListener(v -> {
            campoTexto.setError(null);
            campoHasta.setError(null);
            String escrito = texto.getText().toString().trim();
            if (escrito.isEmpty()) {
                campoTexto.setError(getString(R.string.escribi_el_texto));
                return;
            }
            String elegido = COLORES[0];
            for (int i = 0; i < BOTONES_COLOR.length; i++) {
                if (color.getCheckedRadioButtonId() == BOTONES_COLOR[i]) elegido = COLORES[i];
            }
            int posicion = paraQuien.getSelectedItemPosition();
            String rol = posicion <= 0 ? null : roles[posicion - 1][0];

            v.setEnabled(false); // evita pegarlo dos veces con dos toques
            ClienteApi.crear(this).pegarPostit(preferencias.comedorId(),
                    new PedidoPostit(escrito, elegido, rol, SelectorFecha.valor(hasta)))
                    .enqueue(new Respuesta<Postit>(this) {
                        @Override
                        protected void exito(Postit pegado) {
                            ventana.dismiss();
                            Toast.makeText(PostitsActivity.this, R.string.postit_pegado, Toast.LENGTH_SHORT).show();
                            cargar();
                        }

                        @Override
                        protected void error(ErrorApi error) {
                            // "Mostrar hasta" en el pasado o texto muy largo: debajo del campo.
                            if ("vence_en_el_pasado".equals(error.codigo)) {
                                campoHasta.setError(error.mensaje);
                                return;
                            }
                            String deTexto = errorDeCampo(error, "texto");
                            if (deTexto != null) {
                                campoTexto.setError(deTexto);
                                return;
                            }
                            super.error(error);
                        }

                        @Override
                        protected void alTerminar() {
                            v.setEnabled(true);
                        }
                    });
        });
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
