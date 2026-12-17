package ar.coco.app.util;

import android.Manifest;
import android.app.Activity;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.content.Context;
import android.content.pm.PackageManager;
import android.os.Build;
import android.util.Log;

import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;

import com.google.firebase.FirebaseApp;
import com.google.firebase.FirebaseOptions;
import com.google.firebase.messaging.FirebaseMessaging;
import com.google.gson.Gson;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.modelos.Estado;
import ar.coco.app.api.modelos.PedidoDispositivo;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Notificaciones push (CU-32) del lado de la app.
 *
 * Normalmente una app con Firebase trae adentro el archivo
 * google-services.json. CoCo no: cada instalación (la PC de la demo, un
 * servidor real) puede tener su propio proyecto de Firebase, así que el
 * servidor le pasa los datos en GET /estado y la app se conecta con ellos.
 * Si el servidor no tiene Firebase, todo esto simplemente no hace nada y los
 * avisos siguen en la campana.
 *
 * Todo es "silencioso": si algo falla, queda en Logcat y la app sigue.
 */
public final class Push {

    /** Canal de notificaciones (Android 8+ agrupa y deja silenciar por canal). */
    public static final String CANAL_AVISOS = "avisos";

    private static final String ETIQUETA = "CoCo";

    private Push() {
    }

    /**
     * Al abrir la app o al iniciar sesión: pregunta al servidor si tiene
     * Firebase, se conecta y, si hay sesión, anota este celular.
     */
    public static void alAbrirLaApp(Context contexto) {
        Context app = contexto.getApplicationContext();
        ClienteApi.crear(app).estado().enqueue(new Callback<Estado>() {
            @Override
            public void onResponse(Call<Estado> llamada, Response<Estado> respuesta) {
                Estado estado = respuesta.body();
                if (estado == null || estado.firebase == null) return;
                new Preferencias(app).guardarFirebase(new Gson().toJson(estado.firebase));
                if (conectar(app) && new Preferencias(app).haySesion()) {
                    registrarCelular(app);
                }
            }

            @Override
            public void onFailure(Call<Estado> llamada, Throwable problema) {
                Log.w(ETIQUETA, "No se pudo consultar /estado para el push", problema);
            }
        });
    }

    /**
     * Se conecta a Firebase con los datos guardados. Devuelve false si no hay
     * datos. Lo llama también CocoApp al arrancar (sin pantalla, cuando llega
     * un push con la app cerrada).
     */
    public static boolean conectar(Context contexto) {
        if (!FirebaseApp.getApps(contexto).isEmpty()) return true; // ya conectada
        String json = new Preferencias(contexto).firebase();
        if (json == null) return false;
        try {
            Estado.Firebase datos = new Gson().fromJson(json, Estado.Firebase.class);
            FirebaseOptions opciones = new FirebaseOptions.Builder()
                    .setProjectId(datos.project_id)
                    .setApplicationId(datos.app_id)
                    .setApiKey(datos.api_key)
                    .setGcmSenderId(datos.sender_id)
                    .build();
            FirebaseApp.initializeApp(contexto, opciones);
            return true;
        } catch (RuntimeException problema) {
            Log.e(ETIQUETA, "No se pudo conectar a Firebase", problema);
            return false;
        }
    }

    /** Pide a Firebase el token de este celular y lo manda al servidor. */
    public static void registrarCelular(Context contexto) {
        Context app = contexto.getApplicationContext();
        FirebaseMessaging.getInstance().getToken()
                .addOnSuccessListener(token -> enviarToken(app, token))
                .addOnFailureListener(problema -> Log.w(ETIQUETA, "Firebase no dio el token", problema));
    }

    /** POST /dispositivos. También lo usa CocoMensajeria cuando Firebase cambia el token. */
    public static void enviarToken(Context contexto, String token) {
        if (!new Preferencias(contexto).haySesion()) return; // sin sesión no se anota
        ClienteApi.crear(contexto).registrarDispositivo(new PedidoDispositivo(token)).enqueue(new Callback<Void>() {
            @Override
            public void onResponse(Call<Void> llamada, Response<Void> respuesta) {
                if (!respuesta.isSuccessful()) Log.w(ETIQUETA, "El servidor no anotó el celular: " + respuesta.code());
            }

            @Override
            public void onFailure(Call<Void> llamada, Throwable problema) {
                Log.w(ETIQUETA, "No se pudo anotar el celular para push", problema);
            }
        });
    }

    /** Crea el canal "Avisos" (sin efecto si ya existe o en Android 7). */
    public static void crearCanal(Context contexto) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return;
        NotificationChannel canal = new NotificationChannel(CANAL_AVISOS,
                contexto.getString(R.string.canal_avisos), NotificationManager.IMPORTANCE_DEFAULT);
        canal.setDescription(contexto.getString(R.string.canal_avisos_descripcion));
        contexto.getSystemService(NotificationManager.class).createNotificationChannel(canal);
    }

    /**
     * Android 13+ pide permiso para mostrar notificaciones. Se pregunta una
     * sola vez, ya dentro de la app (no en el ingreso), y solo si el servidor
     * tiene push. Si la persona dice que no, los avisos siguen en la campana.
     */
    public static void pedirPermisoSiHaceFalta(Activity pantalla) {
        Preferencias preferencias = new Preferencias(pantalla);
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.TIRAMISU
                || preferencias.firebase() == null
                || preferencias.pidioPermisoAvisos()
                || ContextCompat.checkSelfPermission(pantalla, Manifest.permission.POST_NOTIFICATIONS)
                == PackageManager.PERMISSION_GRANTED) {
            return;
        }
        preferencias.marcarPermisoAvisosPedido();
        ActivityCompat.requestPermissions(pantalla, new String[]{Manifest.permission.POST_NOTIFICATIONS}, 41);
    }
}
