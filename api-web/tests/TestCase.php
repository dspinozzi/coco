<?php

namespace Tests;

use App\Models\Comedor;
use App\Models\Usuario;
use App\Servicios\ServicioComedores;
use Database\Seeders\CatalogosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

/**
 * Clase base de todas las pruebas de CoCo.
 *
 * - RefreshDatabase: cada prueba arranca con la base vacía (SQLite en
 *   memoria, ver phpunit.xml), así una prueba no ensucia a la otra.
 * - Se cargan los catálogos fijos (roles, unidades, categorías de producto).
 * - Http::fake(): la regla de contraseñas consulta un servicio de internet
 *   (haveibeenpwned) para saber si la contraseña se filtró. En las pruebas
 *   NO se sale a internet: se responde "no apareció en ninguna filtración".
 *   Lo mismo con Open Food Facts: cada prueba simula su respuesta.
 */
abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    /** Indica a RefreshDatabase que corra los seeders indicados en $seeder. */
    protected bool $seed = true;

    protected string $seeder = CatalogosSeeder::class;

    protected function setUp(): void
    {
        parent::setUp();
        Http::fake(['api.pwnedpasswords.com/*' => Http::response('', 200)]);
        // Ninguna prueba sale a internet sin querer: un pedido no simulado falla.
        Http::preventStrayRequests();
    }

    /** Atajo: crea un comedor con su dueño, como lo haría la aplicación real. */
    protected function crearComedor(?Usuario $propietario = null, array $datos = []): Comedor
    {
        return app(ServicioComedores::class)->crear($propietario ?? Usuario::factory()->create(), $datos + [
            'nombre' => 'Comedor '.fake()->unique()->word(),
            'direccion' => 'Calle 1 N° 100',
            'localidad' => 'Quilmes',
            'provincia' => 'Buenos Aires',
        ]);
    }

    /** Atajo: suma a alguien al comedor con los roles indicados (invitación + aceptación). */
    protected function sumarAlComedor(Comedor $comedor, array $roles, ?Usuario $usuario = null): Usuario
    {
        $usuario ??= Usuario::factory()->create();
        $servicio = app(ServicioComedores::class);
        $invitacion = $servicio->invitar($comedor, $comedor->propietario, $roles[0], null);
        $membresia = $servicio->aceptar($invitacion->codigo, $usuario);
        $servicio->cambiarRoles($membresia, $roles, $comedor->propietario);

        return $usuario;
    }
}
