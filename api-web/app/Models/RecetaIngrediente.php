<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un ingrediente de una receta: qué producto del comedor y cuánto, para el
 * rinde base de la receta, en la unidad del producto (S-3, sin conversión).
 */
class RecetaIngrediente extends Model
{
    protected $table = 'receta_ingredientes';

    protected $fillable = ['producto_id', 'cantidad'];

    protected function casts(): array
    {
        return ['cantidad' => 'decimal:3'];
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class);
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
