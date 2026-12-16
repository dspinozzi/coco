<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La "regla" que cargó el planificador en CU-02: receta, turno, porciones,
 * rango de fechas y días de la semana. De ella nacen los menús de cada fecha
 * (menus_programados). Se guarda para poder quitar "toda esta carga" de una
 * vez (CU-02 FA5).
 */
class Programacion extends Model
{
    protected $table = 'programaciones';

    protected $fillable = ['receta_id', 'turno_id', 'fecha_desde', 'fecha_hasta', 'dias_semana', 'porciones_estimadas'];

    protected function casts(): array
    {
        return [
            'fecha_desde' => 'date:Y-m-d',
            'fecha_hasta' => 'date:Y-m-d',
            'porciones_estimadas' => 'integer',
            'dias_generados' => 'integer',
        ];
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class);
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(MenuProgramado::class);
    }
}
