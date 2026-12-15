<?php

namespace Tests\Feature\Acceso;

use App\Models\Usuario;
use App\Notifications\CuentaBloqueada;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Inicio de sesión con token, bloqueo y vencimiento (CU-10).
 * Casos de prueba: CP-ACC-06, CP-ACC-07 y CP-ACC-08.
 */
class SesionApiTest extends TestCase
{
    private function ingresar(Usuario $usuario, string $password = 'Coco#2027')
    {
        return $this->postJson('/api/v1/sesiones', [
            'email' => $usuario->email,
            'password' => $password,
            'dispositivo' => 'Motorola de Marta',
        ]);
    }

    /** CP-ACC-07: ingresar, usar el token y cerrar la sesión. */
    public function test_ingreso_uso_y_cierre_de_sesion(): void
    {
        $usuario = Usuario::factory()->create();
        $comedor = $this->crearComedor($usuario);

        $respuesta = $this->ingresar($usuario)
            ->assertCreated()
            ->assertJsonPath('vence_si_no_se_usa_en_dias', 7)
            ->assertJsonPath('usuario.email', $usuario->email)
            ->assertJsonPath('comedores.0.id', $comedor->id)
            ->assertJsonPath('comedores.0.mis_roles', ['ADMIN']);

        $token = $respuesta->json('token');
        $this->withToken($token)->getJson('/api/v1/yo')->assertOk()->assertJsonPath('id', $usuario->id);

        $this->withToken($token)->deleteJson('/api/v1/sesiones/actual')->assertNoContent();
        $this->assertSame(0, PersonalAccessToken::count());
    }

    public function test_contrasena_incorrecta_responde_401_sin_decir_que_fallo(): void
    {
        $usuario = Usuario::factory()->create();

        $this->ingresar($usuario, 'Otra#2027')->assertUnauthorized()
            ->assertJson(['codigo' => 'credenciales_incorrectas', 'mensaje' => 'Email o contraseña incorrectos.']);

        // Un email que no existe responde exactamente igual (SEG-05).
        $this->postJson('/api/v1/sesiones', ['email' => 'nadie@ejemplo.com', 'password' => 'x', 'dispositivo' => 'x'])
            ->assertUnauthorized()->assertJsonPath('codigo', 'credenciales_incorrectas');
    }

    /** CP-ACC-06: al quinto intento fallido se bloquea, aunque después ponga la correcta. */
    public function test_bloqueo_a_los_cinco_intentos_y_desbloqueo_por_mail(): void
    {
        Notification::fake();
        $usuario = Usuario::factory()->create();

        for ($i = 1; $i <= 4; $i++) {
            $this->ingresar($usuario, 'Mala#2027')->assertUnauthorized();
        }
        $this->ingresar($usuario, 'Mala#2027')->assertStatus(423)->assertJsonPath('codigo', 'cuenta_bloqueada');
        Notification::assertSentToTimes($usuario, CuentaBloqueada::class, 1);

        // Bloqueada: ni con la contraseña correcta.
        $this->ingresar($usuario)->assertStatus(423);

        // El link del mail la desbloquea.
        $link = URL::temporarySignedRoute('cuenta.desbloquear', now()->addHour(), ['usuario' => $usuario->id]);
        $this->get($link)->assertRedirect(route('login'));

        $this->ingresar($usuario)->assertCreated();
        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);
    }

    public function test_un_ingreso_correcto_reinicia_el_contador(): void
    {
        $usuario = Usuario::factory()->create();
        $this->ingresar($usuario, 'Mala#2027');
        $this->ingresar($usuario, 'Mala#2027');
        $this->ingresar($usuario)->assertCreated();

        $this->assertSame(0, $usuario->fresh()->intentos_fallidos);
    }

    /** CP-ACC-08: un token sin usar por más de 7 días deja de servir. */
    public function test_el_token_vence_a_los_siete_dias_sin_uso(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->ingresar($usuario)->json('token');

        $this->travel(6)->days();
        $this->withToken($token)->getJson('/api/v1/yo')->assertOk(); // se usa: renueva el plazo

        $this->travel(8)->days();
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/yo')->assertUnauthorized();
    }

    /** CP-ACC-08: cambiar la contraseña cierra las sesiones de los otros celulares. */
    public function test_cambiar_la_contrasena_revoca_los_otros_tokens(): void
    {
        $usuario = Usuario::factory()->create();
        $este = $this->ingresar($usuario)->json('token');
        $otro = $this->ingresar($usuario)->json('token');

        $this->withToken($este)->putJson('/api/v1/yo/contrasena', [
            'actual' => 'Coco#2027',
            'nueva' => 'Nueva#2028',
            'nueva_confirmation' => 'Nueva#2028',
        ])->assertNoContent();

        $this->app['auth']->forgetGuards();
        $this->withToken($otro)->getJson('/api/v1/yo')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($este)->getJson('/api/v1/yo')->assertOk();
    }

    public function test_cambiar_la_contrasena_exige_la_actual(): void
    {
        $usuario = Usuario::factory()->create();
        $token = $this->ingresar($usuario)->json('token');

        $this->withToken($token)->putJson('/api/v1/yo/contrasena', [
            'actual' => 'Equivocada#1',
            'nueva' => 'Nueva#2028',
            'nueva_confirmation' => 'Nueva#2028',
        ])->assertStatus(422)->assertJsonValidationErrors('actual', 'errores');
    }

    public function test_cambiar_el_email_pide_verificarlo_de_nuevo(): void
    {
        Notification::fake();
        $usuario = Usuario::factory()->create();

        $this->actingAs($usuario, 'sanctum')
            ->patchJson('/api/v1/yo', ['email' => 'nuevo@ejemplo.com', 'celular' => '11 5555-1234'])
            ->assertOk()
            ->assertJsonPath('email', 'nuevo@ejemplo.com');

        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_olvide_mi_contrasena_responde_igual_exista_o_no(): void
    {
        Usuario::factory()->create(['email' => 'ana@ejemplo.com']);

        $existe = $this->postJson('/api/v1/contrasena/olvido', ['email' => 'ana@ejemplo.com'])->assertStatus(202)->json();
        $noExiste = $this->postJson('/api/v1/contrasena/olvido', ['email' => 'nadie@ejemplo.com'])->assertStatus(202)->json();

        $this->assertSame($existe, $noExiste);
    }
}
