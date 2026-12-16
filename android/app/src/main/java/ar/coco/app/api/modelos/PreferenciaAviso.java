package ar.coco.app.api.modelos;

import java.util.List;

/**
 * Preferencia de una persona para un tipo de aviso automático (CU-25, M-16).
 *
 * El servidor manda la lista completa; la app la devuelve igual, con "activo"
 * cambiado (PUT /comedores/{c}/preferencias-avisos). Los campos "nombre" y
 * "bloqueado_por_comedor" el servidor los ignora al guardar.
 */
public class PreferenciaAviso {
    public String tipo;
    public String nombre;
    public boolean activo;
    /** true si el administrador apagó ese aviso para todo el comedor: no se puede prender. */
    public boolean bloqueado_por_comedor;

    /** Cuerpo de GET y PUT: {"avisos": [...]} */
    public static class Lista {
        public List<PreferenciaAviso> avisos;
    }
}
