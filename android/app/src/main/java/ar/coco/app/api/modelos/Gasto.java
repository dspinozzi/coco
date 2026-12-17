package ar.coco.app.api.modelos;

/**
 * Gasto o donación en dinero (esquema "Gasto", CU-27). El monto viaja como
 * texto ("18500.50"): la app no hace cuentas de dinero.
 */
public class Gasto {
    public long id;
    public String tipo;          // "gasto" o "donacion"
    public String categoria;
    public String fecha;         // AAAA-MM-DD
    public String monto;
    public String donante;
    public String descripcion;
    public boolean tiene_comprobante;
    public boolean editable;

    /** Respuesta de POST /gastos: el registro y lo gastado en ese mes. */
    public static class Guardado {
        public Gasto data;
        public String total_gastado_mes;
    }
}
