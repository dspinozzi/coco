<?php

namespace Tests\Feature\Acceso;

use App\Models\Usuario;
use App\Notifications\VerificarEmail;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

/**
 * Registro y verificación del email (CU-09).
 * Casos de prueba: CP-ACC-02, CP-ACC-03 y CP-ACC-04 (docs/entregables/09-casos-de-prueba.md).
 */
class RegistroTest extends TestCase
{
    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Marta',
            'apellido' => 'Sosa',
            'email' => 'Marta@Ejemplo.com ',
            'password' => 'Olla#2027',
            'password_confirmation' => 'Olla#2027',
        ];
    }

    public function test_registro_por_api_crea_la_cuenta_sin_verificar_y_manda_el_mail(): void
    {
        Notification::fake();

        $this->postJson('/api/v1/registro', $this->datos())
            ->assertCreated()
            ->assertJsonPath('usuario.email', 'marta@ejemplo.com');

        $usuario = Usuario::where('email', 'marta@ejemplo.com')->firstOrFail();
        $this->assertFalse($usuario->hasVerifiedEmail());
        Notification::assertSentTo($usuario, VerificarEmail::class);
    }

    /** CP-ACC-04: en la base nunca queda la contraseña en texto. */
    public function test_la_contrasena_se_guarda_solo_como_hash(): void
    {
        $this->postJson('/api/v1/registro', $this->datos())->assertCreated();

        $guardada = Usuario::where('email', 'marta@ejemplo.com')->value('password');
        $this->assertNotSame('Olla#2027', $guardada);
        $this->assertTrue(Hash::check('Olla#2027', $guardada));
    }

    /** CP-ACC-03: contraseñas débiles. */
    public function test_rechaza_contrasenas_debiles(): void
    {
        // Se apaga el límite de 3 registros por minuto para poder probar varias seguidas.
        $this->withoutMiddleware(ThrottleRequests::class);

        foreach (['corta1#', 'sinmayuscula1#', 'SinNumero#', 'SinSimbolo1'] as $debil) {
            $this->postJson('/api/v1/registro', $this->datos(['password' => $debil, 'password_confirmation' => $debil]))
                ->assertStatus(422)
                ->assertJsonPath('codigo', 'datos_invalidos')
                ->assertJsonValidationErrors('password', 'errores');
        }
        $this->assertSame(0, Usuario::count());
    }

    /** CP-ACC-03: contraseña que apareció en filtraciones (servicio simulado). */
    public function test_rechaza_una_contrasena_filtrada(): void
    {
        // El servicio responde con sufijos de hash; se arma el de "Olla#2027".
        $hash = strtoupper(sha1('Olla#2027'));
        Http::swap(new HttpFactory); // descarta la simulación general de TestCase
        Http::fake(['api.pwnedpasswords.com/*' => Http::response(substr($hash, 5).':3054')]);

        $this->postJson('/api/v1/registro', $this->datos())
            ->assertStatus(422)
            ->assertJsonPath('errores.password.0', 'Esa contraseña apareció en filtraciones de datos de internet. Elegí otra.');
    }

    public function test_no_permite_dos_cuentas_con_el_mismo_email(): void
    {
        Usuario::factory()->create(['email' => 'marta@ejemplo.com']);

        $this->postJson('/api/v1/registro', $this->datos())
            ->assertStatus(422)
            ->assertJsonValidationErrors('email', 'errores');
    }

    /** CP-ACC-02: sin verificar no se ingresa; con el link firmado, sí. */
    public function test_sin_verificar_no_ingresa_y_el_link_firmado_lo_habilita(): void
    {
        $usuario = Usuario::factory()->sinVerificar()->create();
        $credenciales = ['email' => $usuario->email, 'password' => 'Coco#2027', 'dispositivo' => 'Prueba'];

        $this->postJson('/api/v1/sesiones', $credenciales)
            ->assertForbidden()
            ->assertJsonPath('codigo', 'email_sin_verificar');

        $link = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $usuario->id, 'hash' => sha1($usuario->email),
        ]);
        $this->get($link)->assertRedirect(route('login'));

        $this->postJson('/api/v1/sesiones', $credenciales)->assertCreated();
    }

    /** CP-ACC-02: un link vencido o alterado no verifica. */
    public function test_link_de_verificacion_vencido_o_alterado_no_sirve(): void
    {
        $usuario = Usuario::factory()->sinVerificar()->create();
        $parametros = ['id' => $usuario->id, 'hash' => sha1($usuario->email)];

        $vencido = URL::temporarySignedRoute('verification.verify', now()->subMinute(), $parametros);
        $this->get($vencido)->assertForbidden();

        $alterado = URL::temporarySignedRoute('verification.verify', now()->addHour(), $parametros).'x';
        $this->get($alterado)->assertForbidden();

        $this->assertFalse($usuario->fresh()->hasVerifiedEmail());
    }

    public function test_registro_web_vuelve_al_ingreso_con_el_aviso(): void
    {
        Notification::fake();

        $this->post('/registro', $this->datos())
            ->assertRedirect(route('login'))
            ->assertSessionHas('estado');
    }
}
