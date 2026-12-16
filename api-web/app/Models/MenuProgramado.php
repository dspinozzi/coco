<?php

namespace App\Models;

use App\Enums\EstadoMenu;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un menú concreto: tal fecha, tal turno, tal receta, tantas porciones, con
 * su estado (RN-05). Puede nacer de una programación (CU-02) o, en la
 * entrega 2, de cocinar sin programar (CU-04 FA3).
 *
 * "vigente" es una columna calculada por la base (1 o NULL): no se escribe.
 */
class MenuProgramado extends Model
{
    protected $table = 'menus_programados';

    protected $fillable = ['turno_id', 'fecha', 'receta_id', 'porciones_estimadas'];

    protected function casts(): array
    {
        return [
            'fecha' => 'date',
            'estado' => EstadoMenu::class,
            'porciones_estimadas' => 'integer',
            'no_planificado' => 'boolean',
            'comedor_id' => 'integer',
            'cancelado_at' => 'datetime',
            'no_realizado_at' => 'datetime',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function programacion(): BelongsTo
    {
        return $this->belongsTo(Programacion::class);
    }

    public function turno(): BelongsTo
    {
        return $this->belongsTo(Turno::class);
    }

    public function receta(): BelongsTo
    {
        return $this->belongsTo(Receta::class);
    }

    public function recetaOriginal(): BelongsTo
    {
        return $this->belongsTo(Receta::class, 'receta_original_id');
    }

    /** Menús no cancelados (como mucho uno por turno y día, RN-11). */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('estado', '!=', EstadoMenu::Cancelado->value);
    }

    /** Fecha pasada y todavía programado: "sin confirmar" (CU-08, CU-22). */
    public function sinConfirmar(): bool
    {
        return $this->estado === EstadoMenu::Programado && $this->fecha->lt(today());
    }

    /** Si se cocinó otra receta que la planificada (CU-04 FA2). */
    public function cambiado(): bool
    {
        return $this->receta_original_id !== null;
    }
}
