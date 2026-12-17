package ar.coco.app.api.modelos;

import java.util.List;

/**
 * Producto del stock (esquema "Producto").
 *
 * Es GENÉRICO ("Arroz largo fino", sin marca): las marcas son sus códigos de
 * barras. Así el mismo arroz de dos marcas tiene un solo stock.
 *
 * Las cantidades llegan como TEXTO ("7.200") y así se guardan: la app no hace
 * cuentas de stock (eso lo decide siempre el servidor, ver CLAUDE.md), solo
 * las muestra.
 */
public class Producto {
    public long id;
    public String nombre;
    public Opcion categoria;
    public UnidadMedida unidad;
    /** Códigos de barras conocidos, cada uno con su marca. */
    public List<Codigo> codigos;
    /** "Gallo, Molinos Ala" (o null): para mostrar debajo del nombre. */
    public String marcas;
    public String stock_actual;
    public String stock_minimo;
    public String fecha_vencimiento;
    /** "normal", "bajo" o "sin_stock": el semáforo de CU-21. */
    public String indicador;
    public boolean por_vencer;
    public boolean activo;

    /** Un código de barras del producto: una marca o presentación. */
    public static class Codigo {
        public long id;
        public String codigo_barras;
        public String marca;
        public String descripcion;
    }
}
