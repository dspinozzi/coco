<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Receta de un comedor (CU-01): qué se cocina, para cuántas porciones rinde
 * (porciones_base) y con qué ingredientes. No tiene fecha: es el "molde"
 * que después se programa (CU-02). Se desactiva, nunca se borra.
 */
class Receta extends Model
{
    protected $table = 'recetas';

    protected $fillable = ['nombre', 'descripcion', 'porciones_base'];

    protected function casts(): array
    {
        return [
            'porciones_base' => 'integer',
            'activo' => 'boolean',
            'comedor_id' => 'integer',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function ingredientes(): HasMany
    {
        return $this->hasMany(RecetaIngrediente::class);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(MenuProgramado::class);
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('activo', true);
    }
}
