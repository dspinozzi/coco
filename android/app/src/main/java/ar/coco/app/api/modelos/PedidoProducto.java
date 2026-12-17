package ar.coco.app.api.modelos;

/**
 * Cuerpo de POST /comedores/{c}/productos (CU-18).
 * El nombre es genérico; "marca" y "descripcion" son las del código de barras
 * (si se escaneó), que queda como primer código del producto.
 */
public class PedidoProducto {
    public String nombre;
    public String marca;
    public String descripcion;
    public long categoria_id;
    public long unidad_medida_id;
    public String codigo_barras;
    public String stock_minimo;
    public String stock_inicial;
    public String fecha_vencimiento;
    /** "manual", "open_food_facts" o "catalogo_coco". */
    public String origen;
}
