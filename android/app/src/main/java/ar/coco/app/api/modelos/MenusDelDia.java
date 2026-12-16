package ar.coco.app.api.modelos;

import java.util.List;

/** Respuesta de GET /menu-del-dia: la fecha consultada y sus menús. */
public class MenusDelDia {
    public String fecha;
    public List<MenuDelDia> data;
}
