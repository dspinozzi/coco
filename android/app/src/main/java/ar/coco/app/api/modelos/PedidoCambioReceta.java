package ar.coco.app.api.modelos;

/** POST /menus/{id}/cambio-receta (CU-04 FA2): la receta nueva y por qué. */
public class PedidoCambioReceta {
    public long receta_id;
    public String motivo;

    public PedidoCambioReceta(long recetaId, String motivo) {
        this.receta_id = recetaId;
        this.motivo = motivo;
    }
}
