package ar.coco.app.api.modelos;

/** Elemento simple de un catálogo (por ejemplo, una categoría de producto). */
public class Opcion {
    public long id;
    public String nombre;

    /** Lo que muestra un desplegable (Spinner). */
    @Override
    public String toString() {
        return nombre;
    }
}
