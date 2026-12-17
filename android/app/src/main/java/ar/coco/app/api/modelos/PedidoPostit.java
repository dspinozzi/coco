package ar.coco.app.api.modelos;

/** Cuerpo de POST /postits (CU-26). Los campos null no se mandan. */
public class PedidoPostit {
    public String texto;
    public String color;
    public String rol_destino;
    public String vence_el;

    public PedidoPostit(String texto, String color, String rolDestino, String venceEl) {
        this.texto = texto;
        this.color = color;
        this.rol_destino = rolDestino;
        this.vence_el = venceEl;
    }
}
