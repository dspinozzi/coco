<?php

namespace App\Models;

use App\Enums\ColorPostit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un post-it del tablero del comedor (tabla `postits`, CU-26).
 * Lo crea y lo archiva solo App\Servicios\ServicioPostits.
 */
class Postit extends Model
{
    protected $fillable = ['comedor_id', 'autor_id', 'texto', 'color', 'rol_destino_id', 'vence_el'];

    protected function casts(): array
    {
        return [
            'color' => ColorPostit::class,
            'vence_el' => 'date',
            'archivado_at' => 'datetime',
            'comedor_id' => 'integer',
            'autor_id' => 'integer',
            'rol_destino_id' => 'integer',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'autor_id');
    }

    /** Rol al que va dirigido; null = para todo el comedor. */
    public function rolDestino(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_destino_id');
    }
}
