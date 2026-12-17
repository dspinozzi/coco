package ar.coco.app.util;

import android.content.Context;
import android.content.SharedPreferences;

/**
 * Lo que la app recuerda entre una apertura y otra:
 *  - la dirección del servidor (en la demo, la IP de la PC de David);
 *  - el token de la sesión (para no pedir la contraseña cada vez);
 *  - el comedor elegido, con su nombre y los roles de la persona en él.
 *
 * Se guarda con SharedPreferences, el almacenamiento "clave = valor" de
 * Android. Es privado de la app: otras apps no lo pueden leer. Además, el
 * token se guarda cifrado con una clave del Android Keystore (SEG-27). Vence
 * solo si no se usa en 7 días (SEG-04), y "Salir" lo borra.
 */
public class Preferencias {

    /**
     * Dirección por defecto: 10.0.2.2 es "la PC" vista desde el EMULADOR de
     * Android Studio. En un celular real se cambia por la IP de la PC.
     */
    public static final String SERVIDOR_POR_DEFECTO = "http://10.0.2.2:8000";

    private static final String ARCHIVO = "coco";
    private static final String SERVIDOR = "servidor";
    private static final String TOKEN = "token";
    private static final String NOMBRE_USUARIO = "nombre_usuario";
    private static final String COMEDOR_ID = "comedor_id";
    private static final String COMEDOR_NOMBRE = "comedor_nombre";
    private static final String COMEDOR_ROLES = "comedor_roles";
    private static final String FIREBASE = "firebase";
    private static final String PIDIO_PERMISO_AVISOS = "pidio_permiso_avisos";

    private final SharedPreferences prefs;

    public Preferencias(Context context) {
        prefs = context.getApplicationContext().getSharedPreferences(ARCHIVO, Context.MODE_PRIVATE);
    }

    public String servidor() {
        return prefs.getString(SERVIDOR, SERVIDOR_POR_DEFECTO);
    }

    public void guardarServidor(String direccion) {
        prefs.edit().putString(SERVIDOR, direccion).apply();
    }

    /** El token se guarda cifrado (ver CifradoToken) y se descifra al leerlo. */
    public String token() {
        String guardado = prefs.getString(TOKEN, null);
        return guardado == null ? null : CifradoToken.descifrar(guardado);
    }

    public boolean haySesion() {
        return token() != null;
    }

    public void guardarSesion(String token, String nombreUsuario) {
        prefs.edit().putString(TOKEN, CifradoToken.cifrar(token)).putString(NOMBRE_USUARIO, nombreUsuario).apply();
    }

    public String nombreUsuario() {
        return prefs.getString(NOMBRE_USUARIO, "");
    }

    /** Borra la sesión y el comedor elegido (la dirección del servidor queda). */
    public void cerrarSesion() {
        prefs.edit().remove(TOKEN).remove(NOMBRE_USUARIO)
                .remove(COMEDOR_ID).remove(COMEDOR_NOMBRE).remove(COMEDOR_ROLES).apply();
    }

    public void guardarComedor(long id, String nombre, java.util.List<String> roles) {
        prefs.edit()
                .putLong(COMEDOR_ID, id)
                .putString(COMEDOR_NOMBRE, nombre)
                .putString(COMEDOR_ROLES, roles == null ? "" : String.join(",", roles))
                .apply();
    }

    public boolean hayComedor() {
        return prefs.getLong(COMEDOR_ID, 0) > 0;
    }

    public long comedorId() {
        return prefs.getLong(COMEDOR_ID, 0);
    }

    public String comedorNombre() {
        return prefs.getString(COMEDOR_NOMBRE, "");
    }

    /**
     * ¿Tiene la persona alguno de estos roles en el comedor elegido?
     * Solo sirve para mostrar u ocultar botones: el servidor vuelve a
     * controlar cada permiso, así que esconder un botón no es la seguridad.
     */
    public boolean tieneAlgunRol(String... roles) {
        String guardados = "," + prefs.getString(COMEDOR_ROLES, "") + ",";
        for (String rol : roles) {
            if (guardados.contains("," + rol + ",")) return true;
        }
        return false;
    }

    /**
     * Datos de Firebase que dio el servidor (CU-32), como texto JSON. Se
     * guardan porque al llegar un push con la app cerrada, Android arranca
     * la app sin pantalla y hay que conectarse a Firebase sin pedirle nada
     * al servidor (CocoApp). No son secretos.
     */
    public String firebase() {
        return prefs.getString(FIREBASE, null);
    }

    public void guardarFirebase(String json) {
        prefs.edit().putString(FIREBASE, json).apply();
    }

    /** Para pedir el permiso de notificaciones una sola vez (si dice que no, no se insiste). */
    public boolean pidioPermisoAvisos() {
        return prefs.getBoolean(PIDIO_PERMISO_AVISOS, false);
    }

    public void marcarPermisoAvisosPedido() {
        prefs.edit().putBoolean(PIDIO_PERMISO_AVISOS, true).apply();
    }
}
