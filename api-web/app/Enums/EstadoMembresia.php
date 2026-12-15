<?php

namespace App\Enums;

/** Estado de la participación de una persona en un comedor. */
enum EstadoMembresia: string
{
    case Activo = 'activo';
    case Baja = 'baja';
}
