<?php

namespace App\Models;

use App\Enums\Modalidad;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un turno de comida del comedor: Desayuno, Almuerzo, "Vianda noche"…
 * (tabla `turnos`, RN-11). Cada menú programado es "tal fecha, tal turno".
 */
class Turno extends Model
{
    protected $table = 'turnos';

    protected $fillable = ['nombre', 'hora', 'modalidad', 'orden', 'activo'];

    protected function casts(): array
    {
        return [
            'modalidad' => Modalidad::class,
            'orden' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function horaCorta(): ?string
    {
        return $this->hora ? substr((string) $this->hora, 0, 5) : null;
    }
}
