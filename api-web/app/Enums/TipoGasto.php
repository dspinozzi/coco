<?php

namespace App\Enums;

/**
 * Tipo de registro de dinero (RN-17): lo que se gastó y lo que se recibió
 * en donación. Se muestran y suman siempre por separado.
 */
enum TipoGasto: string
{
    case Gasto = 'gasto';
    case Donacion = 'donacion';

    public function nombre(): string
    {
        return match ($this) {
            self::Gasto => 'Gasto',
            self::Donacion => 'Donación',
        };
    }
}
