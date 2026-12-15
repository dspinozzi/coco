<?php

namespace Tests\Feature\Comedores;

use App\Enums\CodigoRol;
use App\Models\Invitacion;
use App\Models\Usuario;
use App\Notifications\InvitacionAComedor;
use App\Servicios\ServicioComedores;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Invitar y unirse con código (CU-14, CU-15).
 * Casos de prueba: CP-COM-04 (parte automática) y CP-COM-05.
 */
class InvitacionesTest extends TestCase
{
    /** CP-COM-04: el admin invita con email; la persona ve el comedor y se une. */
    public function test_invitar_y_unirse_con_codigo(): void
    {
        Notification::fake();
        $comedor = $this->crearComedor();

        $codigo = $this->actingAs($comedor->propietario, 'sanctum')
            ->postJson("/api/v1/comedores/{$comedor->id}/invitaciones", ['rol' => 'COCINA', 'email' => 'Marta@Ejemplo.com'])
            ->assertCreated()
            ->assertJsonPath('rol', 'COCINA')
            ->assertJsonPath('email', 'marta@ejemplo.com')
            ->json('codigo');

        $this->assertMatchesRegularExpression('/^[A-HJ-NP-Z2-9]{8}$/', $codigo);
        Notification::assertSentOnDemand(InvitacionAComedor::class);

        $marta = Usuario::factory()->create();
        $this->actingAs($marta, 'sanctum');

        // Se acepta el código escrito con minúsculas y guion, como lo copiaría una persona.
        $escrito = strtolower(substr($codigo, 0, 4).'-'.substr($codigo, 4));
        $this->getJson("/api/v1/invitaciones/{$escrito}")
            ->assertOk()
            ->assertJsonPath('comedor', $comedor->nombre)
            ->assertJsonPath('rol.codigo', 'COCINA');

        $this->postJson("/api/v1/invitaciones/{$codigo}/aceptacion")
            ->assertCreated()
            ->assertJsonPath('id', $comedor->id)
            ->assertJsonPath('mis_roles', ['COCINA']);

        $this->getJson("/api/v1/comedores/{$comedor->id}")->assertOk();
    }

    /** CP-COM-05: código inexistente, usado, vencido y anulado. */
    public function test_codigos_invalidos(): void
    {
        $comedor = $this->crearComedor();
        $persona = Usuario::factory()->create();
        $this->actingAs($persona, 'sanctum');

        $this->getJson('/api/v1/invitaciones/ZZZZ2222')->assertNotFound()
            ->assertJsonPath('codigo', 'invitacion_invalida');

        $usada = $this->invitacion($comedor);
        $this->sumarConCodigo($usada->codigo, Usuario::factory()->create());
        $this->postJson("/api/v1/invitaciones/{$usada->codigo}/aceptacion")->assertNotFound()
            ->assertJsonPath('mensaje', 'Esa invitación ya se usó. Pedile al admin del comedor una nueva.');

        $vencida = $this->invitacion($comedor);
        $this->travel(25)->hours();
        $this->getJson("/api/v1/invitaciones/{$vencida->codigo}")->assertNotFound()
            ->assertJsonPath('mensaje', 'Esa invitación venció (duran 24 horas). Pedile al admin del comedor una nueva.');
        $this->travelBack();

        $anulada = $this->invitacion($comedor);
        $this->actingAs($comedor->propietario, 'sanctum')
            ->deleteJson("/api/v1/comedores/{$comedor->id}/invitaciones/{$anulada->id}")->assertNoContent();
        $this->actingAs($persona, 'sanctum')
            ->getJson("/api/v1/invitaciones/{$anulada->codigo}")->assertNotFound();

        $this->assertNull($persona->membresiaEn($comedor));
    }

    /** CP-COM-05: más de 5 intentos por minuto se frenan (fuerza bruta). */
    public function test_probar_codigos_al_azar_se_frena(): void
    {
        $this->actingAs(Usuario::factory()->create(), 'sanctum');

        for ($i = 0; $i < 5; $i++) {
            $this->getJson('/api/v1/invitaciones/ZZZZ222'.$i)->assertNotFound();
        }
        $this->getJson('/api/v1/invitaciones/ZZZZ2229')->assertStatus(429)
            ->assertJsonPath('codigo', 'demasiados_intentos');
    }

    public function test_quien_ya_es_miembro_no_se_une_dos_veces(): void
    {
        $comedor = $this->crearComedor();
        $invitacion = $this->invitacion($comedor);

        $this->actingAs($comedor->propietario, 'sanctum')
            ->postJson("/api/v1/invitaciones/{$invitacion->codigo}/aceptacion")
            ->assertStatus(409)->assertJsonPath('codigo', 'ya_es_miembro');

        // El código no se gastó.
        $this->assertNull($invitacion->fresh()->usada_at);
    }

    public function test_quien_fue_dado_de_baja_puede_volver_con_otra_invitacion(): void
    {
        $comedor = $this->crearComedor();
        $beto = $this->sumarAlComedor($comedor, [CodigoRol::Stock, CodigoRol::Menu]);
        $membresia = $beto->membresiaEn($comedor);

        $this->actingAs($comedor->propietario, 'sanctum')
            ->deleteJson("/api/v1/comedores/{$comedor->id}/miembros/{$membresia->id}")->assertNoContent();
        $this->assertNull($beto->membresiaEn($comedor));

        $nueva = $this->invitacion($comedor, CodigoRol::Lectura);
        $this->actingAs($beto, 'sanctum')
            ->postJson("/api/v1/invitaciones/{$nueva->codigo}/aceptacion")
            ->assertCreated()
            ->assertJsonPath('mis_roles', ['LECTURA']); // vuelve solo con el rol nuevo
    }

    public function test_unirse_desde_la_web(): void
    {
        $comedor = $this->crearComedor();
        $invitacion = $this->invitacion($comedor, CodigoRol::Gastos);
        $jorge = Usuario::factory()->create();

        // Sin sesión, el link del mail manda a ingresar.
        $this->get("/unirse/{$invitacion->codigo}")->assertRedirect(route('login'));

        $this->actingAs($jorge);
        $this->post('/unirse', ['codigo' => $invitacion->codigoLegible()])
            ->assertRedirect("/unirse/{$invitacion->codigo}");
        $this->get("/unirse/{$invitacion->codigo}")->assertOk()->assertSee($comedor->nombre);
        $this->post("/unirse/{$invitacion->codigo}")->assertRedirect(route('comedores.tablero', $comedor));

        $this->assertTrue($jorge->tieneAlgunRol($comedor, [CodigoRol::Gastos]));
    }

    private function invitacion($comedor, CodigoRol $rol = CodigoRol::Cocina): Invitacion
    {
        return app(ServicioComedores::class)->invitar($comedor, $comedor->propietario, $rol, null);
    }

    private function sumarConCodigo(string $codigo, Usuario $usuario): void
    {
        app(ServicioComedores::class)->aceptar($codigo, $usuario);
    }
}
