<?php

namespace App\Soporte;

use InvalidArgumentException;

/**
 * Cuentas con cantidades de stock SIN errores de redondeo.
 *
 * ¿Cuál es el problema? En PHP (y en casi todos los lenguajes) los números con
 * coma son "float" y no guardan exactamente valores como 0,1: 0.1 + 0.2 da
 * 0.30000000000000004. En un stock eso termina en saldos como 2,9999 kg.
 *
 * La solución que usa CoCo: trabajar en MILÉSIMAS enteras. 2,5 kg se guarda
 * en memoria como 2500 (milésimas de kg). Los enteros se suman y restan
 * siempre exacto. La base usa DECIMAL(12,3), que también es exacto, y la API
 * recibe y devuelve las cantidades como texto ("2.500").
 */
final class Cantidad
{
    /** Convierte "2.5", "2,5" o "-0.125" en milésimas: 2500, 2500, -125. */
    public static function aMilesimas(string|int|float|null $valor): int
    {
        $texto = str_replace(',', '.', trim((string) ($valor ?? '0')));

        if (! preg_match('/^(-)?(\d+)(?:\.(\d{1,3})\d*)?$/', $texto, $partes)) {
            throw new InvalidArgumentException("Cantidad inválida: {$texto}");
        }

        $milesimas = (int) $partes[2] * 1000 + (int) str_pad($partes[3] ?? '', 3, '0');

        return $partes[1] === '-' ? -$milesimas : $milesimas;
    }

    /** Convierte milésimas en texto con 3 decimales: 2500 → "2.500". */
    public static function aTexto(int $milesimas): string
    {
        $signo = $milesimas < 0 ? '-' : '';
        $absoluto = abs($milesimas);

        return $signo.intdiv($absoluto, 1000).'.'.str_pad((string) ($absoluto % 1000), 3, '0', STR_PAD_LEFT);
    }

    /**
     * Texto para mostrar a una persona: sin ceros de más y con coma decimal,
     * como se escribe en Argentina. "2.500" → "2,5"; "3.000" → "3".
     */
    public static function paraMostrar(string|int $valor): string
    {
        $milesimas = is_int($valor) ? $valor : self::aMilesimas($valor);
        $texto = rtrim(rtrim(self::aTexto($milesimas), '0'), '.');

        return str_replace('.', ',', $texto);
    }

    /**
     * RN-04: escala la cantidad de un ingrediente de la receta a las porciones
     * que se van a cocinar. Ejemplo: la receta rinde 10 porciones y lleva
     * 2 kg de arroz; para 25 porciones hacen falta 2 × 25 / 10 = 5 kg.
     *
     * Toda la cuenta es con enteros (milésimas), así no aparecen 4,9999 kg.
     *
     * - Unidades con decimales (kg, litros): se redondea a la milésima más
     *   cercana.
     * - Unidades enteras (unidades, paquetes, latas): se redondea SIEMPRE
     *   hacia arriba, porque no se puede abrir "media lata" del stock y es
     *   mejor que sobre a que falte para cocinar.
     *
     * @param  int  $milesimas  cantidad de la receta, en milésimas
     * @param  int  $porciones  porciones que se van a cocinar
     * @param  int  $rinde  porciones que rinde la receta (porciones_base)
     * @param  bool  $entera  true si la unidad no admite decimales
     * @return int milésimas escaladas
     */
    public static function escalar(int $milesimas, int $porciones, int $rinde, bool $entera = false): int
    {
        if ($rinde <= 0 || $porciones < 0 || $milesimas < 0) {
            throw new InvalidArgumentException('Porciones o cantidad inválidas para escalar.');
        }

        $numerador = $milesimas * $porciones;

        if ($entera) {
            // Redondeo hacia arriba a unidades completas (1000 milésimas).
            $divisor = $rinde * 1000;

            return intdiv($numerador + $divisor - 1, $divisor) * 1000;
        }

        // Redondeo "al más cercano": (2n + d) / 2d con división entera.
        return intdiv($numerador * 2 + $rinde, 2 * $rinde);
    }
}
