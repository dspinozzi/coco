package ar.coco.app.api.modelos;

import java.util.List;

/**
 * Un menú visto desde la cocina (GET /menu-del-dia y GET /menus/{id},
 * esquema "MenuDelDia" del contrato). Las cantidades vienen como texto con
 * punto ("4.875") y ya escaladas por el servidor (RN-04): la app no calcula.
 */
public class MenuDelDia {
    public long id;
    public String fecha;
    public long turno_id;
    public String turno;
    public long receta_id;
    public String receta;
    public int porciones_estimadas;
    public int porciones_base;
    public int porciones_calculadas;
    public String estado;            // programado, confirmado, no_realizado
    public boolean sin_confirmar;
    public boolean cambiado;
    public boolean no_planificado;
    public String receta_original;
    public String motivo_cambio;
    public String motivo_no_realizado;
    /** Lo decide el servidor con los roles, el estado y la fecha. */
    public boolean se_puede_confirmar;
    public String motivo_no_confirmable;
    public List<Ingrediente> ingredientes;
    public Consumo consumo;

    public static class Ingrediente {
        public long producto_id;
        public String producto;
        public String marca;
        public String unidad;
        public boolean unidad_entera;
        public String cantidad_teorica;
        public String stock_actual;
        public String semaforo;      // verde, amarillo, rojo
        public boolean por_vencer;
    }
}
