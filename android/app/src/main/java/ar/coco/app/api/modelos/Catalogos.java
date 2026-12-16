package ar.coco.app.api.modelos;

import java.util.List;

/** Respuesta de GET /catalogos. */
public class Catalogos {
    public List<UnidadMedida> unidades_medida;
    public List<Opcion> categorias_producto;
}
