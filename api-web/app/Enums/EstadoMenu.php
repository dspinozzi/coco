<?php

namespace App\Enums;

/**
 * Estados de un menú programado (RN-05):
 *
 *   programado ──► confirmado      (CU-04: descuenta stock, final)
 *        │    └──► no_realizado    (no se cocinó, final)
 *        └───────► cancelado ──► programado   (quitar / deshacer)
 *
 * Solo en "programado" se puede editar, reemplazar o quitar.
 */
enum EstadoMenu: string
{
    case Programado = 'programado';
    case Confirmado = 'confirmado';
    case NoRealizado = 'no_realizado';
    case Cancelado = 'cancelado';

    public function nombre(): string
    {
        return match ($this) {
            self::Programado => 'Programado',
            self::Confirmado => 'Cocinado · stock descontado',
            self::NoRealizado => 'No realizado',
            self::Cancelado => 'Cancelado',
        };
    }
}
