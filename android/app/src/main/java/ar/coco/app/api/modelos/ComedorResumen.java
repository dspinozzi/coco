package ar.coco.app.api.modelos;

import java.util.List;

/** Un comedor en "Mis comedores", con los roles de la persona en él. */
public class ComedorResumen {
    public long id;
    public String nombre;
    public List<String> mis_roles;
    public int avisos_sin_leer;

    /** ¿La persona tiene alguno de estos roles en el comedor? */
    public boolean tieneAlgunRol(String... roles) {
        if (mis_roles == null) return false;
        for (String rol : roles) {
            if (mis_roles.contains(rol)) return true;
        }
        return false;
    }
}
