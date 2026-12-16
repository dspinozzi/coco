<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * La confirmación de un menú (CU-04): cuántas porciones se cocinaron de
 * verdad, quién confirmó y cuándo. Hay uno solo por menú (RN-06) y no se
 * edita: si hubo un error se corrige con un ajuste de stock.
 */
class Consumo extends Model
{
    protected $table = 'consumos';

    /** Solo created_at: un consumo no se modifica. */
    public const UPDATED_AT = null;

    protected $fillable = ['porciones_reales', 'motivo', 'clave_idempotencia'];

    protected function casts(): array
    {
        return [
            'porciones_reales' => 'integer',
            'confirmado_at' => 'datetime',
        ];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(MenuProgramado::class, 'menu_programado_id');
    }

    public function detalles(): HasMany
    {
        return $this->hasMany(ConsumoDetalle::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'confirmado_por');
    }
}
