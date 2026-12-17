package ar.coco.app.api.modelos;

/** Un post-it del tablero del comedor (esquema "Postit", CU-26). */
public class Postit {
    public long id;
    public String texto;
    public String color;              // amarillo, verde, rosa o celeste
    public String autor;
    public String rol_destino;        // null = para todo el comedor
    public String rol_destino_nombre; // "Cocinero"…, para mostrar
    public String vence_el;           // AAAA-MM-DD o null
    public boolean puedo_archivar;
    public String fecha_hora;
}
