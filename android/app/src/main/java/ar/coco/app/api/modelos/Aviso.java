package ar.coco.app.api.modelos;

/**
 * Un aviso de la bandeja (CU-23), como lo manda GET /comedores/{c}/avisos.
 *
 * Los avisos los genera el servidor (stock bajo, por vencer, cambio de menú,
 * menú sin confirmar) o los manda una persona (aviso manual, CU-24). La app
 * solo los muestra y, al tocarlos, abre la pantalla relacionada.
 */
public class Aviso {
    public long id;
    /** stock_bajo, sin_stock, diferencia_stock, por_vencer, menu_cambiado, menu_no_realizado, menu_sin_confirmar o manual. */
    public String tipo;
    public String titulo;
    public String mensaje;
    /** Producto relacionado (avisos de stock): al tocar, se abre su ficha. */
    public Long producto_id;
    /** Menú relacionado y su fecha "AAAA-MM-DD": al tocar, se abre ese día en Hoy. */
    public Long menu_id;
    public String menu_fecha;
    /** Quién lo mandó; null si lo generó el sistema. */
    public String autor;
    public boolean leido;
    /** true si el problema ya se resolvió (por ejemplo, se repuso el stock). */
    public boolean cerrado;
    public String fecha_hora;
}
