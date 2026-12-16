package ar.coco.app.api.modelos;

/** Un menú del calendario (GET /menus?desde&hasta, CU-22). */
public class MenuResumen {
    public long id;
    public String fecha;
    public String turno;
    public String receta;
    public int porciones_estimadas;
    public String estado;
    public boolean sin_confirmar;
    public boolean cambiado;
    public boolean no_planificado;
}
