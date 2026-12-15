<?php

namespace Tests\Feature\Acceso;

use App\Models\Usuario;
use App\Notifications\RestablecerContrasena;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Acceso desde la web (W-01): ingresar, salir y recuperar la contraseña.
 * Casos de prueba: CP-ACC-05 (parte automática) y CP-ACC-06 en la web.
 */
class AccesoWebTest extends TestCase
{
    public function test_ingresa_y_va_a_mis_comedores(): void
    {
        $usuario = Usuario::factory()->create();

        $this->get('/ingresar')->assertOk()->assertSee('Ingresar');
        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'Coco#2027'])
            ->assertRedirect(route('comedores.index'));
        $this->assertAuthenticatedAs($usuario);

        $this->post('/salir')->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_con_datos_incorrectos_vuelve_con_el_error(): void
    {
        $usuario = Usuario::factory()->create();

        $this->from('/ingresar')
            ->post('/ingresar', ['email' => $usuario->email, 'password' => 'Mala#2027'])
            ->assertRedirect('/ingresar')
            ->assertSessionHasErrors(['email' => 'Email o contraseña incorrectos.']);
        $this->assertGuest();
    }

    public function test_la_web_tambien_bloquea_la_cuenta(): void
    {
        Notification::fake();
        $usuario = Usuario::factory()->create();

        for ($i = 1; $i <= 5; $i++) {
            $this->from('/ingresar')->post('/ingresar', ['email' => $usuario->email, 'password' => 'Mala#2027']);
        }

        $this->assertTrue($usuario->fresh()->estaBloqueado());
    }

    public function test_sin_sesion_las_pantallas_mandan_a_ingresar(): void
    {
        $this->get('/comedores')->assertRedirect(route('login'));
    }

    /** CP-ACC-05: pedir el link, elegir la nueva y entrar con ella. */
    public function test_recuperar_la_contrasena(): void
    {
        Notification::fake();
        $usuario = Usuario::factory()->bloqueado()->create();

        $this->post('/contrasena/olvido', ['email' => $usuario->email])->assertSessionHas('estado');

        $token = null;
        Notification::assertSentTo($usuario, RestablecerContrasena::class, function ($aviso) use (&$token) {
            $token = $aviso->token;

            return true;
        });

        $this->get("/contrasena/nueva/{$token}?email={$usuario->email}")->assertOk();
        $this->post('/contrasena/nueva', [
            'token' => $token,
            'email' => $usuario->email,
            'password' => 'Nueva#2028',
            'password_confirmation' => 'Nueva#2028',
        ])->assertRedirect(route('login'));

        // Además de cambiar la contraseña, desbloquea la cuenta.
        $this->assertFalse($usuario->fresh()->estaBloqueado());
        $this->post('/ingresar', ['email' => $usuario->email, 'password' => 'Nueva#2028'])
            ->assertRedirect(route('comedores.index'));
    }

    public function test_un_token_de_recuperacion_inventado_no_sirve(): void
    {
        $usuario = Usuario::factory()->create();

        $this->from('/contrasena/nueva/inventado')->post('/contrasena/nueva', [
            'token' => 'inventado',
            'email' => $usuario->email,
            'password' => 'Nueva#2028',
            'password_confirmation' => 'Nueva#2028',
        ])->assertSessionHasErrors('email');
    }
}
