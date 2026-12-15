<?php

namespace App\Excepciones;

use Exception;

/**
 * Error esperable de una regla de negocio: "el código ya fue usado", "la
 * cuenta está bloqueada", "no se puede quitar al propietario"...
 *
 * ¿Por qué una excepción propia?
 *   Los servicios (app/Servicios) no saben si los llamó la web o la API. Si
 *   una regla no se cumple, lanzan ErrorDeNegocio con un CÓDIGO estable y un
 *   MENSAJE para la persona. Después, bootstrap/app.php lo convierte:
 *     - en la API: JSON {mensaje, codigo} con el estado HTTP indicado
 *       (formato de errores de 07-interfaces.md);
 *     - en la web: vuelve al formulario y muestra el mensaje.
 *   Así la regla se escribe una sola vez.
 */
class ErrorDeNegocio extends Exception
{
    /**
     * @param  string  $codigo  Código estable que lee la app (ej. "cuenta_bloqueada").
     * @param  string  $mensaje  Texto en español para mostrar.
     * @param  int  $estadoHttp  422 por defecto (datos que no cumplen una regla).
     * @param  string|null  $campo  Campo del formulario al que se refiere, si hay uno.
     */
    public function __construct(
        public readonly string $codigo,
        string $mensaje,
        public readonly int $estadoHttp = 422,
        public readonly ?string $campo = null,
    ) {
        parent::__construct($mensaje);
    }
}
