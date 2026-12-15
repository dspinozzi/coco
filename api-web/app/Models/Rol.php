<?php

namespace App\Models;

use App\Enums\CodigoRol;
use Illuminate\Database\Eloquent\Model;

/**
 * Uno de los seis roles fijos (tabla `roles`). No se crean roles desde la
 * aplicación: los carga RolesSeeder.
 */
class Rol extends Model
{
    protected $table = 'roles';

    /** La tabla no tiene created_at/updated_at: es un catálogo que no cambia. */
    public $timestamps = false;

    protected $fillable = ['codigo', 'nombre', 'descripcion'];

    protected function casts(): array
    {
        return ['codigo' => CodigoRol::class];
    }

    /** Busca el registro de un rol por su código (ADMIN, COCINA…). */
    public static function deCodigo(CodigoRol $codigo): self
    {
        return static::where('codigo', $codigo->value)->firstOrFail();
    }
}
