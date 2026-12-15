<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Punto de entrada de "php artisan db:seed" (o "migrate:fresh --seed").
 *
 * - CatalogosSeeder: siempre (roles, unidades y categorías de producto), porque
 *   sin ellos no se puede crear un comedor ni un producto.
 * - DemoSeeder: solo fuera de producción, para no mezclar datos inventados
 *   con datos reales de un comedor.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogosSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
