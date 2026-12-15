<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Punto de entrada de "php artisan db:seed" (o "migrate:fresh --seed").
 *
 * - RolesSeeder: siempre, porque sin roles no se puede crear ningún comedor.
 * - DemoSeeder: solo fuera de producción, para no mezclar datos inventados
 *   con datos reales de un comedor.
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesSeeder::class);

        if (! app()->isProduction()) {
            $this->call(DemoSeeder::class);
        }
    }
}
