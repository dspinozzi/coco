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
    }
}
