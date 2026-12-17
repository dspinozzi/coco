package ar.coco.app.api.modelos;

/**
 * Respuesta de GET /estado. La pantalla de ingreso solo usa
 * google_client_id: si viene, muestra "Ingresar con Google" (CU-31).
 */
public class Estado {
    public String aplicacion;
    public String base_de_datos;
    public String google_client_id;
}
