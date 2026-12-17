package ar.coco.app.api.modelos;

/**
 * Respuesta de GET /estado. La pantalla de ingreso solo usa
 * google_client_id: si viene, muestra "Ingresar con Google" (CU-31).
 */
public class Estado {
    public String aplicacion;
    public String base_de_datos;
    public String google_client_id;
    /** CU-32: null si el servidor no tiene Firebase configurado. */
    public Firebase firebase;

    /** Datos públicos para que la app se conecte a Firebase. */
    public static class Firebase {
        public String project_id;
        public String app_id;
        public String api_key;
        public String sender_id;
    }
}
