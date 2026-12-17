<?php

namespace App\Models;

use App\Enums\EstadoMembresia;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Un comedor comunitario (tabla `comedores`). Es privado: solo lo ven las
 * personas con una membresía activa (RN-01, SEG-06).
 */
class Comedor extends Model
{
    protected $table = 'comedores';

    protected $fillable = [
        'nombre', 'direccion', 'localidad', 'provincia', 'codigo_postal',
        'alerta_vencimiento', 'dias_aviso_vencimiento',
        'alerta_menu_sin_confirmar', 'hora_avisos',
    ];

    protected function casts(): array
    {
        return [
            'alerta_vencimiento' => 'boolean',
            'alerta_menu_sin_confirmar' => 'boolean',
            'dias_aviso_vencimiento' => 'integer',
            'propietario_id' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function propietario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'propietario_id');
    }

    public function membresias(): HasMany
    {
        return $this->hasMany(Membresia::class);
    }

    public function membresiasActivas(): HasMany
    {
        return $this->membresias()->where('estado', EstadoMembresia::Activo);
    }

    /** Turnos ordenados como se muestran (RN-11). */
    public function turnos(): HasMany
    {
        return $this->hasMany(Turno::class)->orderBy('orden')->orderBy('id');
    }

    public function categoriasGasto(): HasMany
    {
        return $this->hasMany(CategoriaGasto::class)->orderBy('id');
    }

    /** Gastos y donaciones en dinero (CU-27). */
    public function gastos(): HasMany
    {
        return $this->hasMany(Gasto::class);
    }

    /** Post-its del tablero, incluidos los archivados (CU-26). */
    public function postits(): HasMany
    {
        return $this->hasMany(Postit::class);
    }

    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class);
    }

    public function recetas(): HasMany
    {
        return $this->hasMany(Receta::class);
    }

    public function programaciones(): HasMany
    {
        return $this->hasMany(Programacion::class);
    }

    public function menus(): HasMany
    {
        return $this->hasMany(MenuProgramado::class);
    }

    public function invitaciones(): HasMany
    {
        return $this->hasMany(Invitacion::class);
    }

    public function esPropietario(Usuario $usuario): bool
    {
        return $this->propietario_id === $usuario->id;
    }

    /** "07:00:00" de la base → "07:00" para pantallas y API. */
    public function horaAvisosCorta(): string
    {
        return substr((string) $this->hora_avisos, 0, 5);
    }
}
