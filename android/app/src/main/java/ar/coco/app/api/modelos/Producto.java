package ar.coco.app.api.modelos;

/**
 * Producto del stock (esquema "Producto").
 *
 * Las cantidades llegan como TEXTO ("7.200") y así se guardan: la app no hace
 * cuentas de stock (eso lo decide siempre el servidor, ver CLAUDE.md), solo
 * las muestra.
 */
public class Producto {
    public long id;
    public String nombre;
    public String marca;
    public Opcion categoria;
    public UnidadMedida unidad;
    public String codigo_barras;
    public String stock_actual;
    public String stock_minimo;
    public String fecha_vencimiento;
    /** "normal", "bajo" o "sin_stock": el semáforo de CU-21. */
    public String indicador;
    public boolean por_vencer;
    public boolean activo;
}
