package ar.coco.app.ui;

import android.content.Intent;
import android.os.Build;
import android.os.Bundle;
import android.text.InputType;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ProgressBar;
import android.widget.TextView;
import android.widget.Toast;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.ComedorResumen;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Estado;
import ar.coco.app.api.modelos.PedidoSesion;
import ar.coco.app.api.modelos.PedidoSesionGoogle;
import ar.coco.app.api.modelos.Sesion;
import ar.coco.app.util.CocoMensajeria;
import ar.coco.app.util.PermisoRedLocal;
import ar.coco.app.util.Preferencias;
import ar.coco.app.util.Push;

/**
 * M-01 Ingreso (CU-10). Es la primera pantalla de la app (la "launcher").
 *
 * Flujo:
 *  1. Si ya hay un token guardado, no pide nada: pasa directo al comedor.
 *  2. Si no, pide email y contraseña y llama a POST /sesiones.
 *  3. Con la respuesta guarda el token y decide a dónde ir:
 *     - un solo comedor → lo elige solo y abre Stock;
 *     - varios comedores → abre la lista para elegir (M-02).
 *
 * CU-31: si el servidor tiene configurado el ingreso con Google (lo dice
 * GET /estado), aparece "Ingresar con Google". El token que devuelve Google
 * va a POST /sesiones/google y la respuesta es la misma que en el paso 3.
 *
 * Abajo hay un botón para cambiar la dirección del servidor: en la demo es la
 * IP de la PC donde corre "php artisan serve", y cambia según la red wifi.
 */
public class IngresoActivity extends AppCompatActivity {

    private Preferencias preferencias;
    private TextInputLayout campoEmail;
    private TextInputLayout campoContrasena;
    private TextInputEditText email;
    private TextInputEditText contrasena;
    private Button botonIngresar;
    private Button botonGoogle;
    /** ID de cliente web de Google que informó el servidor; null = sin Google. */
    private String googleClientId;
    private ProgressBar cargando;
    private TextView textoServidor;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        // CU-32: en segundo plano, conecta Firebase y anota el celular.
        Push.alAbrirLaApp(this);

        // Paso 1: sesión abierta de antes → no se muestra esta pantalla.
        if (preferencias.haySesion()) {
            irAlSiguientePaso();
            return;
        }

        setContentView(R.layout.activity_ingreso);
        campoEmail = findViewById(R.id.campoEmail);
        campoContrasena = findViewById(R.id.campoContrasena);
        email = findViewById(R.id.email);
        contrasena = findViewById(R.id.contrasena);
        botonIngresar = findViewById(R.id.botonIngresar);
        botonGoogle = findViewById(R.id.botonGoogle);
        cargando = findViewById(R.id.cargando);
        textoServidor = findViewById(R.id.textoServidor);

        mostrarServidor();
        // Android 17+: sin este permiso la app no llega a la PC de la demo.
        PermisoRedLocal.pedirSiHaceFalta(this);
        botonIngresar.setOnClickListener(v -> ingresar());
        botonGoogle.setOnClickListener(v -> ingresarConGoogle());
        findViewById(R.id.botonServidor).setOnClickListener(v -> pedirServidor());
    }

    /**
     * Se pregunta por Google cada vez que la pantalla vuelve a estar visible,
     * no solo al crearla. ¿Por qué? En Android 17, la primera vez aparece el
     * pedido de permiso de red local: mientras está abierto, la consulta a
     * /estado falla y el botón quedaba oculto para siempre. Al cerrar ese
     * diálogo Android llama a onResume y la consulta se repite, ya con permiso.
     */
    @Override
    protected void onResume() {
        super.onResume();
        averiguarSiHayGoogle();
    }

    /** Paso 2: valida que no falten datos y llama a la API. */
    private void ingresar() {
        campoEmail.setError(null);
        campoContrasena.setError(null);
        String textoEmail = texto(email);
        String textoContrasena = texto(contrasena);
        if (textoEmail.isEmpty() || textoContrasena.isEmpty()) {
            campoEmail.setError(textoEmail.isEmpty() ? getString(R.string.completar_ingreso) : null);
            campoContrasena.setError(textoContrasena.isEmpty() ? getString(R.string.completar_ingreso) : null);
            return;
        }

        ocupado(true);
        // "dispositivo" es el nombre del token: así el usuario ve desde la web
        // qué celulares tienen la sesión abierta (por ejemplo "Samsung SM-A135M").
        String dispositivo = Build.MANUFACTURER + " " + Build.MODEL;
        PedidoSesion pedido = new PedidoSesion(textoEmail, textoContrasena, dispositivo);

        ClienteApi.crear(this).iniciarSesion(pedido).enqueue(new Respuesta<Sesion>(this) {
            @Override
            protected void exito(Sesion sesion) {
                alIngresar(sesion);
            }

            @Override
            protected void error(ErrorApi error) {
                // Los errores de email/contraseña se muestran debajo del campo.
                String deEmail = errorDeCampo(error, "email");
                if (deEmail != null) {
                    campoEmail.setError(deEmail);
                } else {
                    super.error(error);
                }
            }

            @Override
            protected void alTerminar() {
                ocupado(false);
            }
        });
    }

    /** Paso 3, común a los dos ingresos: guarda el token y sigue. */
    private void alIngresar(Sesion sesion) {
        preferencias.guardarSesion(sesion.token, sesion.usuario.nombre);
        // Con un único comedor se elige solo (menos toques).
        if (sesion.comedores != null && sesion.comedores.size() == 1) {
            ComedorResumen unico = sesion.comedores.get(0);
            preferencias.guardarComedor(unico.id, unico.nombre, unico.mis_roles);
        }
        Push.alAbrirLaApp(this); // ahora sí hay sesión: anota el celular para push
        irAlSiguientePaso();
    }

    /**
     * Pregunta al servidor si tiene configurado Google. Si no responde (por
     * ejemplo, la PC está apagada) simplemente no aparece el botón: el
     * ingreso con email sigue funcionando y mostrará su propio error.
     */
    private void averiguarSiHayGoogle() {
        ClienteApi.crear(this).estado().enqueue(new Respuesta<Estado>(this) {
            @Override
            protected void exito(Estado estado) {
                googleClientId = estado == null ? null : estado.google_client_id;
                boolean hay = googleClientId != null && !googleClientId.isEmpty();
                botonGoogle.setVisibility(hay ? View.VISIBLE : View.GONE);
            }

            @Override
            protected void error(ErrorApi error) {
                // Silencioso a propósito (ver arriba).
            }
        });
    }

    /** CU-31: abre el selector de Google y manda el token al servidor. */
    private void ingresarConGoogle() {
        ocupado(true);
        IngresoGoogle.abrir(this, googleClientId, new IngresoGoogle.AlTerminar() {
            @Override
            public void conToken(String idToken) {
                String dispositivo = Build.MANUFACTURER + " " + Build.MODEL;
                ClienteApi.crear(IngresoActivity.this)
                        .iniciarSesionConGoogle(new PedidoSesionGoogle(idToken, dispositivo))
                        .enqueue(new Respuesta<Sesion>(IngresoActivity.this) {
                            @Override
                            protected void exito(Sesion sesion) {
                                alIngresar(sesion);
                            }

                            @Override
                            protected void alTerminar() {
                                ocupado(false);
                            }
                        });
            }

            @Override
            public void conError(String mensaje) {
                ocupado(false);
                Toast.makeText(IngresoActivity.this, mensaje, Toast.LENGTH_LONG).show();
            }

            @Override
            public void cancelado() {
                ocupado(false);
            }
        });
    }

    /** Abre la pantalla inicial (Hoy o Stock) si ya hay comedor elegido; si no, la lista de comedores. */
    private void irAlSiguientePaso() {
        Class<?> destino = preferencias.hayComedor() ? Navegacion.pantallaInicial(preferencias) : ComedoresActivity.class;

        // CU-32: se llegó tocando una notificación push.
        long comedorDelAviso = getIntent().getLongExtra(CocoMensajeria.EXTRA_COMEDOR_ID, 0);
        if (comedorDelAviso > 0 && preferencias.hayComedor() && preferencias.comedorId() == comedorDelAviso) {
            // Es del comedor elegido: se abre la bandeja, con la pantalla
            // inicial debajo para que "atrás" lleve ahí.
            startActivities(new Intent[]{new Intent(this, destino), new Intent(this, AvisosActivity.class)});
            finish();
            return;
        }
        if (comedorDelAviso > 0) {
            // Es de otro comedor: se elige el comedor y ahí está la campana.
            destino = ComedoresActivity.class;
        }

        startActivity(new Intent(this, destino));
        finish(); // "atrás" desde la pantalla siguiente no vuelve al ingreso
    }

    /** Diálogo simple con un campo para escribir la dirección del servidor. */
    private void pedirServidor() {
        EditText campo = new EditText(this);
        campo.setInputType(InputType.TYPE_TEXT_VARIATION_URI);
        campo.setText(preferencias.servidor());
        int margen = (int) (16 * getResources().getDisplayMetrics().density);
        campo.setPadding(margen, margen, margen, margen);

        new AlertDialog.Builder(this)
                .setTitle(R.string.servidor)
                .setMessage(R.string.servidor_ayuda)
                .setView(campo)
                .setPositiveButton(R.string.guardar, (dialogo, boton) -> {
                    String direccion = campo.getText().toString().trim();
                    if (!direccion.startsWith("http://") && !direccion.startsWith("https://")) {
                        direccion = "http://" + direccion;
                    }
                    preferencias.guardarServidor(direccion);
                    mostrarServidor();
                    averiguarSiHayGoogle(); // otro servidor, otra configuración
                })
                .setNegativeButton(android.R.string.cancel, null)
                .show();
    }

    private void mostrarServidor() {
        textoServidor.setText(preferencias.servidor());
    }

    /** Mientras espera la respuesta, muestra el círculo y evita tocar dos veces. */
    private void ocupado(boolean siONo) {
        cargando.setVisibility(siONo ? View.VISIBLE : View.GONE);
        botonIngresar.setEnabled(!siONo);
        botonGoogle.setEnabled(!siONo);
    }

    static String texto(TextView campo) {
        return campo.getText() == null ? "" : campo.getText().toString().trim();
    }
}
