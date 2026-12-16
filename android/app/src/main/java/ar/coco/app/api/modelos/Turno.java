package ar.coco.app.api.modelos;

/** Un turno de comida del comedor (GET /turnos): Desayuno, Almuerzo… */
public class Turno {
    public long id;
    public String nombre;
    public boolean activo;

    @Override
    public String toString() {
        return nombre;
    }
}
