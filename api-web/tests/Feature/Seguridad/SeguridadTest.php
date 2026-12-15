<?php

namespace Tests\Feature\Seguridad;

use App\Enums\CodigoRol;
use App\Models\Usuario;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pruebas de seguridad transversales (docs/entregables/07-seguridad.md).
 * Casos de prueba: CP-SEG-01, CP-SEG-02, CP-SEG-05 y CP-SEG-06.
 */
class SeguridadTest extends TestCase
{
    /**
     * CP-SEG-01: alguien de otro comedor recibe 404 (ni siquiera se entera
     * de que el comedor existe), por API y por web.
     */
    public function test_aislamiento_entre_comedores(): void
    {
        $mio = $this->crearComedor();
        $ajeno = $this->crearComedor();
        $yo = $mio->propietario;

        $this->actingAs($yo, 'sanctum');
        $this->getJson("/api/v1/comedores/{$ajeno->id}")->assertNotFound()->assertJsonPath('codigo', 'no_encontrado');
        $this->getJson("/api/v1/comedores/{$ajeno->id}/turnos")->assertNotFound();
        $this->getJson('/api/v1/comedores/999999')->assertNotFound();

        // Recurso de OTRO comedor colgado del mío: también 404.
        $turnoAjeno = $ajeno->turnos()->first();
        $this->patchJson("/api/v1/comedores/{$mio->id}/turnos/{$turnoAjeno->id}", ['nombre' => 'Robado'])->assertNotFound();
        $membresiaAjena = $ajeno->propietario->membresiaEn($ajeno);
        $this->deleteJson("/api/v1/comedores/{$mio->id}/miembros/{$membresiaAjena->id}")->assertNotFound();

        $this->actingAs($yo)->get("/comedores/{$ajeno->id}")->assertNotFound();
        $this->assertNotSame('Robado', $turnoAjeno->fresh()->nombre);
    }

    /** CP-SEG-02: cada rol solo hace lo suyo (matriz de permisos del cap. 6). */
    public function test_permisos_por_rol(): void
    {
        $comedor = $this->crearComedor();
        $cocinera = $this->sumarAlComedor($comedor, [CodigoRol::Cocina]);
        $lectura = $this->sumarAlComedor($comedor, [CodigoRol::Lectura]);
        $otroAdmin = $this->sumarAlComedor($comedor, [CodigoRol::Admin]);

        foreach ([$cocinera, $lectura] as $persona) {
            $this->actingAs($persona, 'sanctum');
            $this->getJson("/api/v1/comedores/{$comedor->id}")->assertOk();            // ver: sí
            $this->getJson("/api/v1/comedores/{$comedor->id}/turnos")->assertOk();     // ver turnos: sí
            $this->patchJson("/api/v1/comedores/{$comedor->id}", ['nombre' => 'X'])
                ->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');
            $this->postJson("/api/v1/comedores/{$comedor->id}/invitaciones", ['rol' => 'ADMIN'])->assertForbidden();
            $this->getJson("/api/v1/comedores/{$comedor->id}/miembros")->assertForbidden();
            $this->postJson("/api/v1/comedores/{$comedor->id}/turnos", ['nombre' => 'X'])->assertForbidden();
        }

        $this->actingAs($cocinera)->get("/comedores/{$comedor->id}/colaboradores")->assertForbidden();
        $this->actingAs($cocinera)->get("/comedores/{$comedor->id}")->assertOk()->assertDontSee('Configuración');

        // Un segundo ADMIN sí puede administrar.
        $this->actingAs($otroAdmin, 'sanctum')
            ->postJson("/api/v1/comedores/{$comedor->id}/invitaciones", ['rol' => 'STOCK'])->assertCreated();
    }

    /** CP-SEG-02: sin token no hay nada (salvo las rutas públicas). */
    public function test_sin_token_responde_401(): void
    {
        $comedor = $this->crearComedor();

        $this->getJson('/api/v1/comedores')->assertUnauthorized();
        $this->getJson("/api/v1/comedores/{$comedor->id}")->assertUnauthorized();
        $this->getJson('/api/v1/catalogos')->assertUnauthorized();
    }

    public function test_un_usuario_desactivado_no_puede_usar_su_token(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $usuario->createToken('celular')->plainTextToken;
        $usuario->forceFill(['activo' => false])->save();

        $this->withToken($token)->getJson('/api/v1/yo')->assertUnauthorized();
    }

    /**
     * CP-SEG-05: todos los formularios web llevan el token CSRF. (Laravel
     * desactiva el control CSRF durante las pruebas, por eso se verifica que
     * cada formulario lo incluya.)
     */
    public function test_los_formularios_web_llevan_token_csrf(): void
    {
        $this->get('/ingresar')->assertSee('name="_token"', false);
        $this->get('/registro')->assertSee('name="_token"', false);

        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario);
        foreach (['/comedores', "/comedores/{$comedor->id}/configuracion", "/comedores/{$comedor->id}/colaboradores"] as $pagina) {
            $html = $this->get($pagina)->assertOk()->getContent();
            $this->assertSame(substr_count($html, '<form'), substr_count($html, 'name="_token"'), "Formulario sin CSRF en {$pagina}");
        }
    }

    /** CP-SEG-06: un error interno no muestra detalles (SQL, archivos, trazas). */
    public function test_los_errores_no_muestran_detalles_internos(): void
    {
        config(['app.debug' => false]);
        Route::middleware('api')->get('/api/v1/prueba-de-error', function () {
            throw new \RuntimeException('SQLSTATE[42S02] tabla secreta /var/www/archivo.php');
        });

        $respuesta = $this->getJson('/api/v1/prueba-de-error')
            ->assertStatus(500)
            ->assertExactJson([
                'mensaje' => 'Ocurrió un error inesperado. Probá de nuevo más tarde.',
                'codigo' => 'error_interno',
            ]);
        $this->assertStringNotContainsString('SQLSTATE', $respuesta->getContent());

        $this->getJson('/api/v1/sesiones')->assertStatus(405)->assertJsonPath('codigo', 'pedido_invalido');
    }

    public function test_catalogo_de_roles(): void
    {
        $this->actingAs(Usuario::factory()->create(), 'sanctum')
            ->getJson('/api/v1/catalogos')
            ->assertOk()
            ->assertJsonCount(6, 'roles')
            ->assertJsonPath('roles.0.codigo', 'ADMIN');
    }
}
