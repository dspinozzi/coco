<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Una línea del consumo: un producto, cuánto pedía la receta (teórica),
 * cuánto se usó (real) y cuánto de eso no estaba en el stock.
 *
 * Además de los ingredientes de la receta puede haber líneas que la receta
 * no pedía (teórica NULL): un REEMPLAZO ("Carne en lugar de Pollo", con
 * reemplaza_producto_id = Pollo) o un producto AGREGADO (sin reemplazo).
 */
class ConsumoDetalle extends Model
{
    protected $table = 'consumo_detalles';

    public const UPDATED_AT = null;

    protected $fillable = ['producto_id', 'reemplaza_producto_id', 'cantidad_teorica', 'cantidad_real', 'cantidad_sin_stock'];

    protected function casts(): array
    {
        return [
            'cantidad_teorica' => 'decimal:3',
            'cantidad_real' => 'decimal:3',
            'cantidad_sin_stock' => 'decimal:3',
        ];
    }

    public function consumo(): BelongsTo
    {
        return $this->belongsTo(Consumo::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /** En un reemplazo, el ingrediente de la receta que no se usó. */
    public function reemplaza(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'reemplaza_producto_id');
    }

    /** true si la receta no pedía este producto (reemplazo o agregado). */
    public function esExtra(): bool
    {
        return $this->cantidad_teorica === null;
    }

    /** El movimiento de stock que generó (no hay si no había nada para descontar). */
    public function movimiento(): HasOne
    {
        return $this->hasOne(MovimientoStock::class);
    }
}
