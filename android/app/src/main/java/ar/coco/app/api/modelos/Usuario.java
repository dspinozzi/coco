package ar.coco.app.api.modelos;

/**
 * Usuario tal como lo devuelve la API (esquema "Usuario" de openapi-v1.yaml).
 *
 * Los modelos son clases simples con campos públicos: Gson (la librería que
 * convierte JSON en objetos) completa cada campo con la clave del mismo
 * nombre. Por eso los nombres coinciden con el JSON (snake_case), aunque no
 * sea el estilo habitual de Java.
 */
public class Usuario {
    public long id;
    public String nombre;
    public String apellido;
    public String email;
    public String celular;
}
