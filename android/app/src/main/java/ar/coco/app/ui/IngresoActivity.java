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

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.ComedorResumen;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.PedidoSesion;
import ar.coco.app.api.modelos.Sesion;
import ar.coco.app.util.PermisoRedLocal;
import ar.coco.app.util.Preferencias;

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
    private ProgressBar cargando;
    private TextView textoServidor;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);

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
        cargando = findViewById(R.id.cargando);
        textoServidor = findViewById(R.id.textoServidor);

        mostrarServidor();
        // Android 17+: sin este permiso la app no llega a la PC de la demo.
        PermisoRedLocal.pedirSiHaceFalta(this);
        botonIngresar.setOnClickListener(v -> ingresar());
        findViewById(R.id.botonServidor).setOnClickListener(v -> pedirServidor());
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
                preferencias.guardarSesion(sesion.token, sesion.usuario.nombre);
                // Paso 3: con un único comedor se elige solo (menos toques).
                if (sesion.comedores != null && sesion.comedores.size() == 1) {
                    ComedorResumen unico = sesion.comedores.get(0);
                    preferencias.guardarComedor(unico.id, unico.nombre, unico.mis_roles);
                }
                irAlSiguientePaso();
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

    /** Abre la pantalla inicial (Hoy o Stock) si ya hay comedor elegido; si no, la lista de comedores. */
    private void irAlSiguientePaso() {
        Class<?> destino = preferencias.hayComedor() ? Navegacion.pantallaInicial(preferencias) : ComedoresActivity.class;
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
    }

    static String texto(TextView campo) {
        return campo.getText() == null ? "" : campo.getText().toString().trim();
    }
}
