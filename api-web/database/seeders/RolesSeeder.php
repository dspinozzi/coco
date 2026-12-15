<?php

namespace Database\Seeders;

use App\Enums\CodigoRol;
use App\Models\Rol;
use Illuminate\Database\Seeder;

/**
 * Carga los 6 roles fijos de CoCo (tabla "roles").
 *
 * Los roles son un catálogo cerrado: la lista sale del enum CodigoRol, que es
 * la única fuente de verdad. Se usa updateOrCreate para que correr el seeder
 * dos veces no duplique filas (es "idempotente").
 */
class RolesSeeder extends Seeder
{
    public function run(): void
    {
        foreach (CodigoRol::cases() as $rol) {
            Rol::updateOrCreate(
                ['codigo' => $rol->value],
                ['nombre' => $rol->nombre(), 'descripcion' => $rol->descripcion()],
            );
        }
    }
}
