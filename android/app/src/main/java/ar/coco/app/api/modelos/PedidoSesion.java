package ar.coco.app.api.modelos;

/** Cuerpo de POST /sesiones. "dispositivo" sirve para reconocer cada sesión. */
public class PedidoSesion {
    public final String email;
    public final String password;
    public final String dispositivo;

    public PedidoSesion(String email, String password, String dispositivo) {
        this.email = email;
        this.password = password;
        this.dispositivo = dispositivo;
    }
}
