<?php

namespace App\Enums;

/**
 * Tipos de aviso (columna notificaciones.tipo).
 *
 * Cada tipo automático sabe a qué roles le corresponde (CU-05 a CU-08) y
 * cómo se llama en pantalla. "manual" (CU-24) no se puede apagar (RN-10).
 * diferencia_stock queda en el DER para una mejora futura y todavía no se genera.
 */
enum TipoAviso: string
{
    case StockBajo = 'stock_bajo';
    case SinStock = 'sin_stock';
    case DiferenciaStock = 'diferencia_stock';
    case PorVencer = 'por_vencer';
    case MenuCambiado = 'menu_cambiado';
    case MenuNoRealizado = 'menu_no_realizado';
    case MenuSinConfirmar = 'menu_sin_confirmar';
    case Manual = 'manual';

    /** Nombre para la pantalla de preferencias y la bandeja. */
    public function nombre(): string
    {
        return match ($this) {
            self::StockBajo => 'Stock bajo',
            self::SinStock => 'Sin stock',
            self::DiferenciaStock => 'Diferencia de stock',
            self::PorVencer => 'Productos por vencer',
            self::MenuCambiado => 'Cambio de menú',
            self::MenuNoRealizado => 'Menú que no se cocinó',
            self::MenuSinConfirmar => 'Menú sin confirmar',
            self::Manual => 'Aviso del equipo',
        };
    }

    /**
     * Roles que reciben cada aviso automático (destinatarios de CU-05 a CU-08).
     *
     * @return array<CodigoRol>
     */
    public function roles(): array
    {
        return match ($this) {
            self::StockBajo, self::SinStock, self::DiferenciaStock => [CodigoRol::Admin, CodigoRol::Stock, CodigoRol::Menu],
            self::PorVencer => [CodigoRol::Admin, CodigoRol::Stock, CodigoRol::Menu, CodigoRol::Cocina],
            self::MenuCambiado, self::MenuNoRealizado => [CodigoRol::Admin, CodigoRol::Menu, CodigoRol::Stock, CodigoRol::Cocina],
            self::MenuSinConfirmar => [CodigoRol::Admin, CodigoRol::Menu, CodigoRol::Cocina],
            self::Manual => CodigoRol::cases(),
        };
    }

    /** Tipos que la persona puede apagar en sus preferencias (CU-25). */
    public static function configurables(): array
    {
        return [self::StockBajo, self::SinStock, self::PorVencer, self::MenuCambiado, self::MenuNoRealizado, self::MenuSinConfirmar];
    }
}
