package ar.coco.app.api.modelos;

/** Una línea del historial de stock (esquema "Movimiento"). */
public class Movimiento {
    public long id;
    /** inicial, compra, donacion, consumo, ajuste o merma. */
    public String tipo;
    public String cantidad;
    public String saldo_resultante;
    public String fecha_vencimiento;
    /** Marca del ingreso, si se cargó. */
    public String marca;
    public String usuario;
    public String observacion;
    public String fecha_hora;
}
