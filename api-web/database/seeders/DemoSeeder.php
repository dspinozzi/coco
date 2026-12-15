<?php

namespace Database\Seeders;

use App\Enums\CodigoRol;
use App\Models\Usuario;
use App\Servicios\ServicioComedores;
use Database\Factories\UsuarioFactory;
use Illuminate\Database\Seeder;

/**
 * Datos de demostración: un comedor con su equipo, para mostrar CoCo sin
 * tener que cargar todo a mano. Los nombres son inventados.
 *
 * Todos los usuarios tienen la contraseña UsuarioFactory::CONTRASENA
 * ("Coco#2027") y el email ya verificado. Ejemplo para entrar:
 *     ana@demo.coco  /  Coco#2027
 *
 * Usa ServicioComedores igual que la aplicación real, así el comedor demo
 * nace con sus turnos y categorías como cualquier otro.
 */
class DemoSeeder extends Seeder
{
    public function run(ServicioComedores $comedores): void
    {
        $ana = $this->usuario('Ana', 'Gómez', 'ana@demo.coco');

        $comedor = $comedores->crear($ana, [
            'nombre' => 'Rayito de Sol',
            'direccion' => 'Calle 14 N° 1520',
            'localidad' => 'Florencio Varela',
            'provincia' => 'Buenos Aires',
            'codigo_postal' => '1888',
        ]);

        // Ana es la dueña (ADMIN) y además cocina.
        $comedores->cambiarRoles($comedor->membresias()->first(), [CodigoRol::Admin, CodigoRol::Cocina], $ana);

        $equipo = [
            ['Carlos', 'Ruiz', 'carlos@demo.coco', [CodigoRol::Stock, CodigoRol::Menu]],
            ['Marta', 'Sosa', 'marta@demo.coco', [CodigoRol::Cocina]],
            ['Lucía', 'Pérez', 'lucia@demo.coco', [CodigoRol::Cocina]],
            ['Jorge', 'Paz', 'jorge@demo.coco', [CodigoRol::Gastos]],
        ];

        // Cada colaborador entra como en la vida real: el admin lo invita y
        // la persona acepta el código. Después se ajustan sus roles.
        foreach ($equipo as [$nombre, $apellido, $email, $roles]) {
            $persona = $this->usuario($nombre, $apellido, $email);
            $invitacion = $comedores->invitar($comedor, $ana, $roles[0], null);
            $membresia = $comedores->aceptar($invitacion->codigo, $persona);
            $comedores->cambiarRoles($membresia, $roles, $ana);
        }
    }

    private function usuario(string $nombre, string $apellido, string $email): Usuario
    {
        return Usuario::factory()->create([
            'nombre' => $nombre,
            'apellido' => $apellido,
            'email' => $email,
        ]);
    }
}
