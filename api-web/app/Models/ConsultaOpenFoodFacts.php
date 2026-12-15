<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Respuesta guardada de Open Food Facts para un código de barras.
 * La clave es el propio código (no hay id autoincremental).
 */
class ConsultaOpenFoodFacts extends Model
{
    protected $table = 'consultas_open_food_facts';

    protected $primaryKey = 'codigo_barras';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['codigo_barras', 'encontrado', 'nombre', 'marca', 'categoria_sugerida', 'respuesta', 'consultado_at'];

    protected function casts(): array
    {
        return [
            'encontrado' => 'boolean',
            'respuesta' => 'array',
            'consultado_at' => 'datetime',
        ];
    }
}
