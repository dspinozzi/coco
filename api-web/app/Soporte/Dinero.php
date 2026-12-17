<?php

namespace App\Soporte;

use InvalidArgumentException;

/**
 * Montos en pesos SIN errores de redondeo: igual que Cantidad, pero en
 * CENTAVOS enteros. $ 18.500,50 se maneja como 1850050.
 *
 * Dos formas de escribir un monto:
 *  - la API recibe "18500.50" (punto decimal, sin separador de miles);
 *  - en la web la gente escribe como en Argentina: "18.500,50", "18500,5"
 *    o "18.500". desdeTexto() entiende las dos.
 */
final class Dinero
{
    /**
     * "18500.50" → 1850050; "18.500,50" → 1850050; "18.500" → 1850000.
     *
     * Regla: si hay coma, la coma es el decimal y los puntos son miles. Si
     * no hay coma, un punto seguido de exactamente 3 cifras se toma como
     * separador de miles ("18.500" son dieciocho mil quinientos, no 18,5).
     */
    public static function aCentavos(string|int|float|null $valor): int
    {
        $texto = str_replace([' ', '$'], '', trim((string) ($valor ?? '')));

        if (str_contains($texto, ',')) {
            $texto = str_replace(['.', ','], ['', '.'], $texto);
        } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $texto)) {
            $texto = str_replace('.', '', $texto);
        }

        if (! preg_match('/^(\d+)(?:\.(\d{1,2}))?$/', $texto, $partes)) {
            throw new InvalidArgumentException("Monto inválido: {$valor}");
        }

        return (int) $partes[1] * 100 + (int) str_pad($partes[2] ?? '', 2, '0');
    }

    /** 1850050 → "18500.50" (para la base y la API). */
    public static function aTexto(int $centavos): string
    {
        return intdiv($centavos, 100).'.'.str_pad((string) ($centavos % 100), 2, '0', STR_PAD_LEFT);
    }

    /** 1850050 o "18500.50" → "$ 18.500,50" (para mostrar). */
    public static function paraMostrar(int|string $monto): string
    {
        $centavos = is_int($monto) ? $monto : self::aCentavos($monto);

        return '$ '.number_format($centavos / 100, 2, ',', '.');
    }

    /** Para planillas: "18500,50" (sin "$" ni puntos, coma decimal). */
    public static function paraPlanilla(int|string $monto): string
    {
        $centavos = is_int($monto) ? $monto : self::aCentavos($monto);

        return str_replace('.', ',', self::aTexto($centavos));
    }

    /** Para un campo de formulario: "18500,50"; sin centavos, "18500". */
    public static function paraEditar(int|string $monto): string
    {
        $texto = self::paraPlanilla($monto);

        return str_ends_with($texto, ',00') ? substr($texto, 0, -3) : $texto;
    }
}
