package ar.coco.app.api.modelos;

/**
 * Respuesta de GET /comedores/{c}/escaneos/{codigo} (CU-19).
 * encontrado_en: "comedor" (viene producto y la marca de ese código),
 * "open_food_facts" o "catalogo_coco" (viene sugerencia) o "ninguno".
 * Si no es del comedor, "parecidos" trae productos con nombre parecido al
 * sugerido, para preguntar "¿Qué producto es?" antes de crear uno nuevo.
 */
public class ResultadoEscaneo {
    public String codigo_barras;
    public String encontrado_en;
    public Producto producto;
    public String marca;
    public Sugerencia sugerencia;
    public java.util.List<Producto> parecidos;

    public static class Sugerencia {
        public String nombre;
        public String marca;
        public Long categoria_id_sugerida;
        /** Solo la trae el catálogo de CoCo (Open Food Facts no la informa). */
        public Long unidad_medida_id_sugerida;
        public String cantidad_envase;
        public String fuente;
        /** "catalogo_coco" u "open_food_facts": se devuelve tal cual en el alta. */
        public String origen;
    }
}
