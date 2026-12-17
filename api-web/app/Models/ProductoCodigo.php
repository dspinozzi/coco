<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un código de barras de un producto (tabla producto_codigos): una marca o
 * presentación concreta. Un producto genérico ("Arroz largo fino") puede
 * tener varios: Gallo 1 kg, Molinos 500 g, etc. El stock es uno solo, el del
 * producto; el código sirve para reconocerlo al escanear.
 */
class ProductoCodigo extends Model
{
    protected $table = 'producto_codigos';

    protected $fillable = ['comedor_id', 'producto_id', 'codigo_barras', 'marca', 'descripcion', 'origen'];

    protected function casts(): array
    {
        return ['comedor_id' => 'integer', 'producto_id' => 'integer'];
    }

    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }
}
