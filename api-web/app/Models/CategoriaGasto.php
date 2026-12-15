<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Categoría de gasto del comedor (tabla `categorias_gasto`, RN-17). En esta
 * etapa solo se crean las seis por defecto junto con el comedor; la pantalla
 * para editarlas y la carga de gastos llegan en la Etapa 6.
 */
class CategoriaGasto extends Model
{
    protected $table = 'categorias_gasto';

    protected $fillable = ['nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }
}
