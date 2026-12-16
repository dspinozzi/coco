package ar.coco.app.api.modelos;

/**
 * Respuesta de GET /comedores/{c}/escaneos/{codigo} (CU-19).
 * encontrado_en: "comedor" (viene producto), "open_food_facts" (viene
 * sugerencia) o "ninguno".
 */
public class ResultadoEscaneo {
    public String codigo_barras;
    public String encontrado_en;
    public Producto producto;
    public Sugerencia sugerencia;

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
