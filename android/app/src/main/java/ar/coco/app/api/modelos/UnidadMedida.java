package ar.coco.app.api.modelos;

/** Unidad de medida: kg, g, l, ml, u, paq. "entera" = se cuenta sin decimales. */
public class UnidadMedida {
    public long id;
    public String codigo;
    public String nombre;
    public boolean entera;

    @Override
    public String toString() {
        return nombre + " (" + codigo + ")";
    }
}
