<?php

namespace App\Enums;

/**
 * Tipos de movimiento de stock (columna movimientos_stock.tipo).
 *
 * - inicial: stock con el que se da de alta un producto (CU-18).
 * - compra y donacion: ingresos (CU-20). La donación de mercadería NO es un
 *   gasto: no tiene valor en pesos (decisión de David, S-21).
 * - consumo: lo que descuenta la cocina al confirmar un menú (CU-04, Etapa 5).
 * - ajuste: corrección por conteo; puede sumar o restar (CU-20 FA1).
 * - merma: pérdida por vencido, roto, etc. (CU-20 FA2).
 */
enum TipoMovimiento: string
{
    case Inicial = 'inicial';
    case Compra = 'compra';
    case Donacion = 'donacion';
    case Consumo = 'consumo';
    case Ajuste = 'ajuste';
    case Merma = 'merma';

    public function nombre(): string
    {
        return match ($this) {
            self::Inicial => 'Stock inicial',
            self::Compra => 'Compra',
            self::Donacion => 'Donación',
            self::Consumo => 'Consumo',
            self::Ajuste => 'Ajuste',
            self::Merma => 'Merma',
        };
    }

    /** Tipos que una persona puede cargar a mano en CU-20. */
    public static function manuales(): array
    {
        return [self::Compra, self::Donacion, self::Ajuste, self::Merma];
    }
}
