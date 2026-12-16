package ar.coco.app.api.modelos;

/** POST /menus: cocinar hoy algo que no estaba programado (CU-04 FA3). */
public class PedidoSinProgramar {
    public long receta_id;
    public long turno_id;
    public int porciones;

    public PedidoSinProgramar(long recetaId, long turnoId, int porciones) {
        this.receta_id = recetaId;
        this.turno_id = turnoId;
        this.porciones = porciones;
    }
}
