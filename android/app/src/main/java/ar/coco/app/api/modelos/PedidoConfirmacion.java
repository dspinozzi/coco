package ar.coco.app.api.modelos;

import java.util.ArrayList;
import java.util.List;

/**
 * Lo que manda la app al confirmar un menú (POST /menus/{id}/confirmacion).
 *
 * clave_idempotencia: un UUID que la app genera UNA vez al abrir la
 * pantalla. Si se corta la conexión y se reintenta, va la MISMA clave y el
 * servidor no descuenta dos veces (RN-07).
 */
public class PedidoConfirmacion {
    public String clave_idempotencia;
    public int porciones_reales;
    public boolean confirmar_sin_stock;
    /** Si viene, lo cocinado queda además como receta nueva con este nombre. */
    public String guardar_como_receta;
    public List<Linea> lineas = new ArrayList<>();

    public static class Linea {
        public long producto_id;
        public String cantidad_real;
        /** "Usé otro" (RN-20): id del ingrediente de la receta que se reemplazó; null si no. */
        public Long reemplaza_producto_id;

        public Linea(long productoId, String cantidadReal) {
            this.producto_id = productoId;
            this.cantidad_real = cantidadReal;
        }

        public Linea(long productoId, String cantidadReal, Long reemplaza) {
            this(productoId, cantidadReal);
            this.reemplaza_producto_id = reemplaza;
        }
    }
}
