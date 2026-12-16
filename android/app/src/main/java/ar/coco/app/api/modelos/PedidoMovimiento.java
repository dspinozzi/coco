package ar.coco.app.api.modelos;

/**
 * Cuerpo de POST …/productos/{p}/movimientos (CU-20).
 * Los campos que quedan en null no se mandan (Gson los omite).
 */
public class PedidoMovimiento {
    public String tipo;
    public String cantidad;
    public String cantidad_contada;
    public String fecha_vencimiento;
    public String observacion;
}
