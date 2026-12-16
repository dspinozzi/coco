<?php

namespace App\Models;

use App\Enums\TipoAviso;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;

/**
 * Un aviso (tabla `notificaciones`). Se escribe una vez y se reparte a
 * varias personas con `notificacion_destinatarios` (relación destinatarios).
 * Lo crea y lo actualiza solo App\Servicios\ServicioAvisos.
 */
class Notificacion extends Model
{
    protected $table = 'notificaciones';

    /** Solo created_at: la última actualización va en actualizada_at (CU-05 FA1). */
    const UPDATED_AT = null;

    protected $fillable = ['comedor_id', 'tipo', 'titulo', 'mensaje', 'producto_id', 'menu_programado_id', 'creada_por'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoAviso::class,
            'actualizada_at' => 'datetime',
            'cerrada_at' => 'datetime',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'creada_por');
    }

    /** Menú del aviso (cambio, no realizado o sin confirmar), para saber su fecha. */
    public function menu(): BelongsTo
    {
        return $this->belongsTo(MenuProgramado::class, 'menu_programado_id');
    }

    /** Personas a las que les llegó, con la fecha de lectura en la pivote. */
    public function destinatarios(): BelongsToMany
    {
        return $this->belongsToMany(Usuario::class, 'notificacion_destinatarios', 'notificacion_id', 'usuario_id')
            ->withPivot('leida_at');
    }

    public function scopeAbiertas(Builder $consulta): void
    {
        $consulta->whereNull('cerrada_at');
    }

    /** Fecha y hora que se muestra: la de la última actualización, si la hubo. */
    public function fechaHora(): Carbon
    {
        return $this->actualizada_at ?? $this->created_at;
    }
}
