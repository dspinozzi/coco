<?php

namespace Tests\Feature\Comedores;

use App\Enums\CodigoRol;
use Tests\TestCase;

/**
 * Roles de los colaboradores y protección del dueño (CU-16, RN-16).
 * Caso de prueba: CP-COM-06.
 */
class MiembrosTest extends TestCase
{
    public function test_asignar_y_quitar_roles(): void
    {
        $comedor = $this->crearComedor();
        $marta = $this->sumarAlComedor($comedor, [CodigoRol::Cocina]);
        $membresia = $marta->membresiaEn($comedor);
        $this->actingAs($comedor->propietario, 'sanctum');

        $this->putJson("/api/v1/comedores/{$comedor->id}/miembros/{$membresia->id}", ['roles' => ['COCINA', 'STOCK']])
            ->assertOk()
            ->assertJsonPath('roles', ['COCINA', 'STOCK'])
            ->assertJsonPath('es_propietario', false);

        $this->putJson("/api/v1/comedores/{$comedor->id}/miembros/{$membresia->id}", ['roles' => []])
            ->assertStatus(422)->assertJsonValidationErrors('roles', 'errores');

        $this->putJson("/api/v1/comedores/{$comedor->id}/miembros/{$membresia->id}", ['roles' => ['JEFE']])
            ->assertStatus(422);

        $this->getJson("/api/v1/comedores/{$comedor->id}/miembros")->assertOk()->assertJsonCount(2, 'data');
    }

    /** RN-16: el dueño no pierde ADMIN ni puede ser quitado. */
    public function test_el_dueno_esta_protegido(): void
    {
        $comedor = $this->crearComedor();
        $duena = $comedor->propietario;
        $propia = $duena->membresiaEn($comedor);
        $this->actingAs($duena, 'sanctum');

        $this->putJson("/api/v1/comedores/{$comedor->id}/miembros/{$propia->id}", ['roles' => ['COCINA']])
            ->assertStatus(422)->assertJsonPath('codigo', 'propietario_sin_admin');

        $this->putJson("/api/v1/comedores/{$comedor->id}/miembros/{$propia->id}", ['roles' => ['ADMIN', 'COCINA']])
            ->assertOk();

        $this->deleteJson("/api/v1/comedores/{$comedor->id}/miembros/{$propia->id}")
            ->assertStatus(422)->assertJsonPath('codigo', 'propietario_no_se_quita');
    }

    public function test_otro_admin_tampoco_puede_quitarle_admin_al_dueno(): void
    {
        $comedor = $this->crearComedor();
        $otroAdmin = $this->sumarAlComedor($comedor, [CodigoRol::Admin]);
        $delDueno = $comedor->propietario->membresiaEn($comedor);

        $this->actingAs($otroAdmin, 'sanctum')
            ->putJson("/api/v1/comedores/{$comedor->id}/miembros/{$delDueno->id}", ['roles' => ['LECTURA']])
            ->assertStatus(422);
    }

    public function test_quitar_a_alguien_le_saca_el_acceso(): void
    {
        $comedor = $this->crearComedor();
        $lucia = $this->sumarAlComedor($comedor, [CodigoRol::Cocina]);
        $membresia = $lucia->membresiaEn($comedor);

        $this->actingAs($comedor->propietario, 'sanctum')
            ->deleteJson("/api/v1/comedores/{$comedor->id}/miembros/{$membresia->id}")->assertNoContent();

        $this->actingAs($lucia, 'sanctum')
            ->getJson("/api/v1/comedores/{$comedor->id}")->assertNotFound();
    }

    public function test_cambiar_roles_desde_la_web(): void
    {
        $comedor = $this->crearComedor();
        $carlos = $this->sumarAlComedor($comedor, [CodigoRol::Stock]);
        $membresia = $carlos->membresiaEn($comedor);

        $this->actingAs($comedor->propietario)
            ->put("/comedores/{$comedor->id}/colaboradores/{$membresia->id}", ['roles' => ['STOCK', 'MENU']])
            ->assertSessionHas('estado');

        $this->assertSame(['MENU', 'STOCK'], $membresia->fresh()->codigosDeRol());
    }
}
