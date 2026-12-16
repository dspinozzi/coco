<?php

namespace App\Console\Commands;

use App\Models\Comedor;
use App\Servicios\ServicioAvisos;
use Illuminate\Console\Command;

/**
 * Tarea diaria de avisos (CU-07 por vencer y CU-08 menú sin confirmar).
 *
 * El programador de tareas de Laravel la ejecuta cada minuto (routes/console.php)
 * y en cada pasada atiende solo a los comedores cuya "hora de avisos"
 * (CU-17, por defecto 07:00, hora de Buenos Aires) coincide con la hora
 * actual. Así cada comedor recibe sus avisos a la hora que eligió.
 *
 * Para probar a mano, sin esperar la hora:
 *     php artisan coco:avisos-diarios --todos
 *
 * Volver a correrla el mismo día no duplica avisos (ver ServicioAvisos).
 */
class AvisosDiarios extends Command
{
    protected $signature = 'coco:avisos-diarios {--todos : Corre para todos los comedores, sin mirar la hora de avisos}';

    protected $description = 'Genera los avisos diarios de productos por vencer y menús sin confirmar';

    public function handle(ServicioAvisos $avisos): int
    {
        $hora = now()->format('H:i');
        $comedores = Comedor::where('activo', true)->get()
            ->filter(fn (Comedor $c) => $this->option('todos') || $c->horaAvisosCorta() === $hora);

        $total = 0;
        foreach ($comedores as $comedor) {
            $total += $avisos->avisosDiarios($comedor);
        }
        $this->info("Comedores revisados: {$comedores->count()}. Avisos creados o renovados: {$total}.");

        return self::SUCCESS;
    }
}
