<?php

namespace Database\Seeders;

use App\Models\CategoriaProducto;
use App\Models\UnidadMedida;
use Illuminate\Database\Seeder;

/**
 * Catálogos fijos que toda instalación de CoCo necesita: roles, unidades de
 * medida y categorías de producto (iguales para todos los comedores).
 *
 * Igual que RolesSeeder, usa updateOrCreate para poder correrse varias veces
 * sin duplicar filas.
 */
class CatalogosSeeder extends Seeder
{
    /** codigo => [nombre, entera]. "Entera" = se cuenta sin decimales. */
    public const UNIDADES = [
        'kg' => ['Kilogramo', false],
        'g' => ['Gramo', false],
        'l' => ['Litro', false],
        'ml' => ['Mililitro', false],
        'u' => ['Unidad', true],
        'paq' => ['Paquete', true],
    ];

    public const CATEGORIAS = [
        'Almacén', 'Lácteos', 'Carnes', 'Verduras y frutas',
        'Panificados', 'Bebidas', 'Limpieza', 'Otros',
    ];

    public function run(): void
    {
        $this->call(RolesSeeder::class);

        foreach (self::UNIDADES as $codigo => [$nombre, $entera]) {
            UnidadMedida::updateOrCreate(['codigo' => $codigo], ['nombre' => $nombre, 'entera' => $entera]);
        }
        foreach (self::CATEGORIAS as $nombre) {
            CategoriaProducto::firstOrCreate(['nombre' => $nombre]);
        }
    }
}
