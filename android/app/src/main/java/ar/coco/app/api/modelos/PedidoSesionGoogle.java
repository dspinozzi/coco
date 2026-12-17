package ar.coco.app.api.modelos;

/**
 * Cuerpo de POST /sesiones/google (CU-31): el ID token que dio Google y el
 * nombre del celular (igual que en el ingreso con contraseña, para que la
 * persona vea desde dónde tiene la sesión abierta).
 */
public class PedidoSesionGoogle {
    public final String id_token;
    public final String dispositivo;

    public PedidoSesionGoogle(String idToken, String dispositivo) {
        this.id_token = idToken;
        this.dispositivo = dispositivo;
    }
}
