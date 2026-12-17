<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Categoría de gasto del comedor (tabla `categorias_gasto`, RN-17). Al crear
 * el comedor vienen seis; el Administrador las renombra, agrega o desactiva
 * (CU-28). No se borran: una desactivada sigue en los meses donde tuvo gastos.
 */
class CategoriaGasto extends Model
{
    protected $table = 'categorias_gasto';

    protected $fillable = ['nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean', 'comedor_id' => 'integer'];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class, 'categoria_gasto_id');
    }
}
