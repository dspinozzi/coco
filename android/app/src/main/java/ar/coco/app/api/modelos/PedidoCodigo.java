package ar.coco.app.api.modelos;

/**
 * Cuerpo de POST /comedores/{c}/productos/{p}/codigos: "este código es otra
 * marca de este producto" (respuesta a "¿Qué producto es?" al escanear).
 */
public class PedidoCodigo {
    public final String codigo_barras;
    public final String marca;
    public final String descripcion;
    public final String origen;

    public PedidoCodigo(String codigoBarras, String marca, String descripcion, String origen) {
        this.codigo_barras = codigoBarras;
        this.marca = marca;
        this.descripcion = descripcion;
        this.origen = origen;
    }
}
