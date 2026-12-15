<?php

namespace App\Models;

use App\Enums\CodigoRol;
use App\Enums\EstadoMembresia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * "Esta persona participa de este comedor" (tabla `membresias`). Los roles
 * cuelgan de la membresía, no de la persona: así alguien puede ser Cocinero
 * en un comedor y Solo lectura en otro (decisión del 15/12).
 */
class Membresia extends Model
{
    protected $table = 'membresias';

    protected $fillable = ['comedor_id', 'usuario_id', 'estado', 'invitacion_id', 'baja_at'];

    protected function casts(): array
    {
        return [
            'estado' => EstadoMembresia::class,
            'baja_at' => 'datetime',
        ];
    }

    public function comedor(): BelongsTo
    {
        return $this->belongsTo(Comedor::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    /**
     * Roles por la tabla pivote membresia_roles. La pivote no tiene modelo
     * propio: Eloquent la maneja con belongsToMany (ver diagrama de clases).
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Rol::class, 'membresia_roles', 'membresia_id', 'rol_id')
            ->withPivot('asignado_por')
            ->withTimestamps();
    }

    /** @return array<string> Códigos de rol ("ADMIN", "COCINA"…) ordenados. */
    public function codigosDeRol(): array
    {
        return $this->roles->map(fn (Rol $rol) => $rol->codigo->value)->sort()->values()->all();
    }

    /** @param  array<CodigoRol>  $roles */
    public function tieneAlgunRol(array $roles): bool
    {
        $buscados = array_map(fn (CodigoRol $r) => $r->value, $roles);

        return count(array_intersect($this->codigosDeRol(), $buscados)) > 0;
    }

    public function estaActiva(): bool
    {
        return $this->estado === EstadoMembresia::Activo;
    }
}
