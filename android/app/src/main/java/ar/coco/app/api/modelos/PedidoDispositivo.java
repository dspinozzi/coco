package ar.coco.app.api.modelos;

/** Cuerpo de POST /dispositivos (CU-32): el token push de este celular. */
public class PedidoDispositivo {
    public final String token_push;

    public PedidoDispositivo(String tokenPush) {
        this.token_push = tokenPush;
    }
}
