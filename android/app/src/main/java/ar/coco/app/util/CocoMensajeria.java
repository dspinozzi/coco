package ar.coco.app.util;

import android.Manifest;
import android.app.PendingIntent;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.os.Build;

import androidx.core.app.NotificationCompat;
import androidx.core.app.NotificationManagerCompat;
import androidx.core.content.ContextCompat;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;

import java.util.Map;

import ar.coco.app.R;
import ar.coco.app.ui.IngresoActivity;

/**
 * Recibe los mensajes de Firebase (CU-32 paso 3).
 *
 * El servidor manda mensajes de "solo datos" (titulo, mensaje, comedor…),
 * así este método se llama siempre, con la app abierta o cerrada, y la
 * notificación se arma igual en los dos casos.
 */
public class CocoMensajeria extends FirebaseMessagingService {

    /** Extras que viajan en el toque de la notificación hasta IngresoActivity. */
    public static final String EXTRA_COMEDOR_ID = "push_comedor_id";

    @Override
    public void onMessageReceived(RemoteMessage mensaje) {
        Map<String, String> datos = mensaje.getData();
        String titulo = datos.get("titulo");
        String texto = datos.get("mensaje");
        if (titulo == null) return; // no es un aviso de CoCo

        // Si la persona no dio permiso (Android 13+), no se muestra nada: el
        // aviso igual está en la campana de la app.
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
                && ContextCompat.checkSelfPermission(this, Manifest.permission.POST_NOTIFICATIONS)
                != PackageManager.PERMISSION_GRANTED) {
            return;
        }

        // Al tocarla se abre la app por la pantalla de ingreso, que sabe
        // llevar a la bandeja del comedor correcto (o pedir que se elija).
        Intent abrir = new Intent(this, IngresoActivity.class)
                .putExtra(EXTRA_COMEDOR_ID, parsear(datos.get("comedor_id")))
                .addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        int id = (int) parsear(datos.get("aviso_id"));
        PendingIntent alTocar = PendingIntent.getActivity(this, id, abrir,
                PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);

        NotificationCompat.Builder notificacion = new NotificationCompat.Builder(this, Push.CANAL_AVISOS)
                .setSmallIcon(R.drawable.ic_notificacion)
                .setContentTitle(titulo)
                .setContentText(texto)
                .setStyle(new NotificationCompat.BigTextStyle().bigText(texto))
                .setSubText(datos.get("comedor")) // con varios comedores, de cuál es
                .setColor(ContextCompat.getColor(this, R.color.coco_azul))
                .setContentIntent(alTocar)
                .setAutoCancel(true);

        NotificationManagerCompat.from(this).notify(id, notificacion.build());
    }

    /** Firebase cambió el token de este celular: se le avisa al servidor. */
    @Override
    public void onNewToken(String token) {
        Push.enviarToken(this, token);
    }

    private static long parsear(String numero) {
        try {
            return numero == null ? 0 : Long.parseLong(numero);
        } catch (NumberFormatException e) {
            return 0;
        }
    }
}
