package ar.coco.app.api.modelos;

/** Categoría de gasto del comedor (GET /categorias-gasto, CU-28). */
public class CategoriaGasto {
    public long id;
    public String nombre;
    public boolean activo;

    /** El Spinner muestra lo que devuelve toString(). */
    @Override
    public String toString() {
        return nombre;
    }
}
