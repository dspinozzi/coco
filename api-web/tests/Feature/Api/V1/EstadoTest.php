<?php

namespace Tests\Feature\Api\V1;

use Tests\TestCase;

/**
 * Pruebas automáticas de la ruta GET /api/v1/estado.
 *
 * Se ejecutan con:  php artisan test
 * Usan SQLite en memoria (configurado en phpunit.xml), así no tocan la base
 * MySQL de desarrollo ni hace falta tener MySQL levantado para correrlas.
 */
class EstadoTest extends TestCase
{
    /** La API responde 200 y avisa que la base de datos está disponible. */
    public function test_la_api_informa_que_esta_funcionando(): void
    {
        $respuesta = $this->getJson('/api/v1/estado');

        $respuesta->assertOk()
            ->assertJson([
                'aplicacion' => config('app.name'),
                'version_api' => 'v1',
                'base_de_datos' => 'ok',
            ])
            // Verificamos que estén todas las claves del contrato JSON, porque
            // la app Android va a depender de ellas.
            ->assertJsonStructure([
                'aplicacion', 'version_api', 'base_de_datos', 'zona_horaria', 'fecha_hora',
            ]);
    }

    /** La ruta protegida rechaza a quien no manda token (401, no autorizado). */
    public function test_la_ruta_protegida_exige_token(): void
    {
        $this->getJson('/api/v1/yo')
            ->assertUnauthorized()
            ->assertJson(['codigo' => 'no_autenticado']);
    }
}
