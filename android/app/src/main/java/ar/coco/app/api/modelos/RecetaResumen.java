package ar.coco.app.api.modelos;

/** Una receta en una lista para elegir (GET /recetas). */
public class RecetaResumen {
    public long id;
    public String nombre;
    public int porciones_base;

    /** Lo que muestra una lista de Android (ArrayAdapter usa toString). */
    @Override
    public String toString() {
        return nombre;
    }
}
