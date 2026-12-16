package ar.coco.app.api.modelos;

import java.util.List;
import java.util.Map;

/**
 * Formato de TODOS los errores de la API (07-interfaces.md §1.3):
 * { "mensaje": "...", "codigo": "...", "errores": { "campo": ["..."] } }
 */
public class ErrorApi {
    public String mensaje;
    public String codigo;
    public Map<String, List<String>> errores;
}
