package ar.coco.app.api.modelos;

/**
 * Aviso manual (CU-24) para POST /comedores/{c}/avisos. Desde la app va a todo
 * el equipo; elegir roles o personas se hace desde la web.
 */
public class PedidoAviso {
    public final String titulo;
    public final String mensaje;

    public PedidoAviso(String titulo, String mensaje) {
        this.titulo = titulo;
        this.mensaje = mensaje;
    }

    /** Respuesta: el id del aviso y a cuántas personas les llegó. */
    public static class Enviado {
        public long id;
        public int destinatarios;
    }
}
