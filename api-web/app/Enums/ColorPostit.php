<?php

namespace App\Enums;

/**
 * Colores del post-it (CU-26). Cuatro pastel, para distinguir notas de un
 * vistazo sin que el tablero quede chillón. El valor es el que se guarda en
 * postits.color y el que viaja en la API.
 */
enum ColorPostit: string
{
    case Amarillo = 'amarillo';
    case Verde = 'verde';
    case Rosa = 'rosa';
    case Celeste = 'celeste';

    public function nombre(): string
    {
        return ucfirst($this->value);
    }
}
