<?php

namespace App\Models;

use App\Enums\TipoGasto;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Un gasto o una donación en dinero (tabla `gastos`, CU-27, RN-17).
 * Las reglas (quién, hasta cuándo se corrige) están en ServicioGastos.
 */
class Gasto extends Model
{
    protected $table = 'gastos';

    protected $fillable = ['tipo', 'categoria_gasto_id', 'fecha', 'monto', 'donante', 'descripcion'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoGasto::class,
            'comedor_id' => 'integer',
            'registrado_por' => 'integer',
            'categoria_gasto_id' => 'integer',
            // decimal:2 = siempre texto con 2 decimales ("20000.00"), en MariaDB y en SQLite.
            'monto' => 'decimal:2',
        ];
    }

    /** Igual que en MenuProgramado: se guarda "AAAA-MM-DD" (así coincide en SQLite y MariaDB). */
    protected function fecha(): Attribute
    {
        return Attribute::make(
            get: fn ($valor) => $valor === null ? null : Carbon::parse($valor)->startOfDay(),
            set: fn ($valor) => Carbon::parse($valor)->toDateString(),
        );
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(CategoriaGasto::class, 'categoria_gasto_id');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }
}
