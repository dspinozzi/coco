package ar.coco.app.api.modelos;

import java.util.List;

/** Lo que se registró al confirmar un menú (esquema "Consumo", CU-04). */
public class Consumo {
    public long id;
    public long menu_id;
    public int porciones_reales;
    public String confirmado_por;
    public String confirmado_at;
    public List<Linea> lineas;

    public static class Linea {
        public long producto_id;
        public String producto;
        public String unidad;
        public String cantidad_teorica;
        public String cantidad_real;
        public String cantidad_descontada;
        public String cantidad_sin_stock;
        /** "Usé otro" (RN-20): el ingrediente de la receta que este producto reemplazó. */
        public Long reemplaza_producto_id;
        public String reemplaza;
        /** true si se agregó un producto que la receta no tenía. */
        public boolean agregado;
    }

    /** La receta guardada con "Guardar como receta nueva" (o null). */
    public RecetaNueva receta_nueva;

    public static class RecetaNueva {
        public long id;
        public String nombre;
    }
}
