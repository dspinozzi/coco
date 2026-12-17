<?php

namespace App\Models;

use App\Enums\TipoMovimiento;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Movimiento de stock (tabla movimientos_stock): una línea del historial.
 *
 * Los movimientos son "inmutables": se crean y nunca se modifican ni se
 * borran. Un error se corrige con otro movimiento (un ajuste). Por eso no
 * tiene updated_at y bloquea update/delete a nivel modelo.
 */
class MovimientoStock extends Model
{
    protected $table = 'movimientos_stock';

    /** Solo hay created_at (ver la migración). */
    public const UPDATED_AT = null;

    protected $fillable = [
        'comedor_id', 'producto_id', 'tipo', 'cantidad', 'saldo_resultante',
        'fecha_vencimiento', 'marca', 'consumo_detalle_id', 'usuario_id', 'observacion',
    ];

    protected function casts(): array
    {
        return [
            'tipo' => TipoMovimiento::class,
            'cantidad' => 'decimal:3',
            'saldo_resultante' => 'decimal:3',
            'fecha_vencimiento' => 'date',
        ];
    }

    protected static function booted(): void
    {
        // Defensa extra de RN-18: si algún código intentara editar o borrar
        // un movimiento, falla en vez de alterar el historial.
        static::updating(fn () => throw new \LogicException('Los movimientos de stock no se modifican.'));
        static::deleting(fn () => throw new \LogicException('Los movimientos de stock no se borran.'));
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
