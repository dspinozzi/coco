<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Unidad de medida del catálogo fijo (kg, g, l, ml, u, paq). */
class UnidadMedida extends Model
{
    protected $table = 'unidades_medida';

    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'entera'];

    protected function casts(): array
    {
        return ['entera' => 'boolean'];
    }
}
