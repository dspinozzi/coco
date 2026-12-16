package ar.coco.app.api.modelos;

import java.util.List;

/** Respuesta de POST /sesiones (CU-10): el token y los comedores de la persona. */
public class Sesion {
    public String token;
    public int vence_si_no_se_usa_en_dias;
    public Usuario usuario;
    public List<ComedorResumen> comedores;
}
