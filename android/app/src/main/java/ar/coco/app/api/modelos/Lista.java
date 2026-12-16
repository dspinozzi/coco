package ar.coco.app.api.modelos;

import java.util.List;

/**
 * Respuesta con una lista dentro de "data" y, si es paginada, "meta".
 * Es "genérica" (<T>): sirve para listas de comedores, productos, etc.
 */
public class Lista<T> {
    public List<T> data;
    public Paginacion meta;

    public static class Paginacion {
        public int pagina;
        public int por_pagina;
        public int total;
        public int ultima_pagina;
        /** Solo en la bandeja de avisos: el número de la campana (avisos sin leer). */
        public int no_leidos;
    }
}
