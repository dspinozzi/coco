package ar.coco.app.api.modelos;

/** Cuerpo de POST /comedores/{c}/productos (CU-18). */
public class PedidoProducto {
    public String nombre;
    public String marca;
    public long categoria_id;
    public long unidad_medida_id;
    public String codigo_barras;
    public String stock_minimo;
    public String stock_inicial;
    public String fecha_vencimiento;
    /** "manual" u "open_food_facts". */
    public String origen;
}
