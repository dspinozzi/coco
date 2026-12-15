<?php

namespace App\Enums;

/**
 * Cómo se sirve un turno de comida (RN-11): se come en el local o se retira
 * como vianda.
 */
enum Modalidad: string
{
    case EnLocal = 'en_local';
    case Vianda = 'vianda';

    public function nombre(): string
    {
        return $this === self::EnLocal ? 'En el local' : 'Retiro de vianda';
    }
}
