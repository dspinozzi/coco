package ar.coco.app.api.modelos;

/** Un pedido que solo lleva un motivo, por ejemplo "no se cocinó" (CU-04 FA4). */
public class PedidoMotivo {
    public String motivo;

    public PedidoMotivo(String motivo) {
        this.motivo = motivo;
    }
}
