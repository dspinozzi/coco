package ar.coco.app.util;

import android.app.Activity;
import android.content.pm.PackageManager;
import android.os.Build;

/**
 * Pide el permiso de "red local" (Android 17 en adelante).
 *
 * Desde Android 17 (API 37), una app que apunta a esa versión NO puede
 * conectarse a direcciones de la red de la casa (192.168.x.x, 10.x.x.x…) sin
 * el permiso ACCESS_LOCAL_NETWORK, que la persona acepta en un cartel del
 * sistema. Sin él, la conexión se descarta en silencio y termina en "tiempo
 * de espera agotado", aunque el navegador del celular sí llegue a la PC.
 *
 * En la demo el servidor es la PC de la casa, así que el permiso hace falta.
 * Con un servidor en internet (https://...) no se usaría, pero pedirlo no
 * molesta: el cartel aparece una sola vez.
 *
 * Fuente: https://developer.android.com/privacy-and-security/local-network-permission
 */
public final class PermisoRedLocal {

    /** Se escribe como texto porque la constante solo existe desde el SDK 37. */
    private static final String PERMISO = "android.permission.ACCESS_LOCAL_NETWORK";
    private static final int API_ANDROID_17 = 37;
    private static final int CODIGO_PEDIDO = 37;

    private PermisoRedLocal() {
    }

    /** Muestra el cartel del sistema si el celular lo necesita y todavía no se aceptó. */
    public static void pedirSiHaceFalta(Activity pantalla) {
        if (Build.VERSION.SDK_INT < API_ANDROID_17) return; // antes de Android 17 no existe
        if (pantalla.checkSelfPermission(PERMISO) == PackageManager.PERMISSION_GRANTED) return;
        pantalla.requestPermissions(new String[]{PERMISO}, CODIGO_PEDIDO);
    }
}
