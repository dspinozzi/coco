<?php

namespace Tests\Feature\Acceso;

use App\Models\Usuario;
use App\Servicios\ServicioGoogle;
use Firebase\JWT\JWT;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Ingresar con Google (CU-31). Caso de prueba CP-ACC-09.
 *
 * Las pruebas no salen a internet: se crea un par de claves RSA "de mentira",
 * se firman tokens con la privada (como haría Google) y se simula que
 * GOOGLE_CERTS publica la pública. Así se prueba la verificación de verdad
 * (firma, vencimiento, aud, iss), no un atajo.
 */
class IngresoGoogleTest extends TestCase
{
    private const CLIENT_ID = 'cliente-web-de-coco.apps.googleusercontent.com';

    private string $clavePrivada = '';

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.google.client_id' => self::CLIENT_ID]);

        // Par de claves RSA para firmar los tokens de prueba.
        $par = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        openssl_pkey_export($par, $this->clavePrivada);
        $detalles = openssl_pkey_get_details($par)['rsa'];
        $base64url = fn (string $binario) => rtrim(strtr(base64_encode($binario), '+/', '-_'), '=');

        Http::fake([ServicioGoogle::GOOGLE_CERTS => Http::response(['keys' => [[
            'kty' => 'RSA', 'alg' => 'RS256', 'use' => 'sig', 'kid' => 'clave-1',
            'n' => $base64url($detalles['n']), 'e' => $base64url($detalles['e']),
        ]]])]);
    }

    /** Arma un ID token como el de Google, con datos que se pueden pisar. */
    private function token(array $cambios = []): string
    {
        $datos = $cambios + [
            'iss' => 'https://accounts.google.com',
            'aud' => self::CLIENT_ID,
            'sub' => '110248495921238986420',
            'email' => 'lucia.google@gmail.com',
            'email_verified' => true,
            'given_name' => 'Lucía',
            'family_name' => 'Pérez',
            'iat' => time(),
            'exp' => time() + 3600,
        ];

        return JWT::encode($datos, $this->clavePrivada, 'RS256', 'clave-1');
    }

    private function ingresarDesdeLaApp(string $token)
    {
        return $this->postJson('/api/v1/sesiones/google', ['id_token' => $token, 'dispositivo' => 'Motorola de Lucía']);
    }

    /** Paso 1 de CP-ACC-09: cuenta nueva, sin contraseña y con el email verificado. */
    public function test_cuenta_nueva_se_crea_sin_contrasena_y_verificada(): void
    {
        $this->ingresarDesdeLaApp($this->token())
            ->assertCreated()
            ->assertJsonPath('usuario.email', 'lucia.google@gmail.com')
            ->assertJsonPath('usuario.nombre', 'Lucía')
            ->assertJsonPath('comedores', []);

        $usuario = Usuario::where('email', 'lucia.google@gmail.com')->sole();
        $this->assertNull($usuario->password);
        $this->assertSame('google', $usuario->proveedor_login);
        $this->assertSame('110248495921238986420', $usuario->proveedor_id);
        $this->assertTrue($usuario->hasVerifiedEmail());

        // Un segundo ingreso usa la misma cuenta (no crea otra).
        $this->ingresarDesdeLaApp($this->token())->assertCreated();
        $this->assertSame(1, Usuario::count());
    }

    /** Paso 2: quien ya tenía cuenta con contraseña entra a SU cuenta. */
    public function test_cuenta_existente_se_vincula_por_email(): void
    {
        $ana = Usuario::factory()->create(['email' => 'ana.gomez@ejemplo.com']);
        $comedor = $this->crearComedor($ana);

        $this->ingresarDesdeLaApp($this->token(['email' => 'ANA.GOMEZ@ejemplo.com', 'sub' => 'sub-de-ana']))
            ->assertCreated()
            ->assertJsonPath('usuario.id', $ana->id)
            ->assertJsonPath('comedores.0.id', $comedor->id);

        $ana->refresh();
        $this->assertSame('sub-de-ana', $ana->proveedor_id);
        $this->assertSame('local', $ana->proveedor_login, 'sigue pudiendo entrar con su contraseña');
        $this->assertNotNull($ana->password);
    }

    /** Pasos 3 y 4: token para otra aplicación, de otro emisor, vencido o alterado. */
    public function test_tokens_no_validos_se_rechazan_sin_crear_nada(): void
    {
        $alterado = $this->token();
        $alterado[strlen($alterado) - 2] = $alterado[strlen($alterado) - 2] === 'A' ? 'B' : 'A';

        $casos = [
            'otra aplicación' => $this->token(['aud' => 'otra-app.apps.googleusercontent.com']),
            'otro emisor' => $this->token(['iss' => 'https://otro.example.com']),
            'vencido' => $this->token(['iat' => time() - 7200, 'exp' => time() - 3600]),
            'email sin verificar' => $this->token(['email_verified' => false]),
            'firma alterada' => $alterado,
            'no es un token' => 'hola',
        ];

        foreach ($casos as $caso => $token) {
            $this->ingresarDesdeLaApp($token)
                ->assertStatus(401)
                ->assertJsonPath('codigo', 'google_invalido');
        }
        $this->assertSame(0, Usuario::count(), 'no se creó ninguna cuenta');
    }

    /** Paso 5: el bloqueo y la baja también valen para Google. */
    public function test_cuenta_bloqueada_o_desactivada_no_entra(): void
    {
        $ana = Usuario::factory()->create(['email' => 'lucia.google@gmail.com']);
        $ana->forceFill(['bloqueado_at' => now()])->save();
        $this->ingresarDesdeLaApp($this->token())->assertStatus(423)->assertJsonPath('codigo', 'cuenta_bloqueada');

        $ana->forceFill(['bloqueado_at' => null, 'activo' => false])->save();
        $this->ingresarDesdeLaApp($this->token())->assertStatus(403)->assertJsonPath('codigo', 'cuenta_desactivada');
    }

    /** Ingresar con Google desde la web: misma verificación, sesión con cookie. */
    public function test_ingreso_web_con_google(): void
    {
        $this->get('/ingresar')->assertOk()->assertSee('g_id_signin', false)->assertSee(self::CLIENT_ID);

        $this->post('/ingresar/google', ['credential' => $this->token()])
            ->assertRedirect(route('comedores.index'));
        $this->assertAuthenticatedAs(Usuario::where('email', 'lucia.google@gmail.com')->sole());
    }

    public function test_ingreso_web_con_token_invalido_vuelve_con_el_error(): void
    {
        $this->from('/ingresar')->post('/ingresar/google', ['credential' => 'hola'])
            ->assertRedirect('/ingresar')
            ->assertSessionHasErrors(['general' => 'No pudimos verificar tu cuenta de Google. Probá de nuevo.']);
        $this->assertGuest();
    }

    /** La app averigua el client ID preguntándole al servidor (un solo lugar de configuración). */
    public function test_estado_informa_el_client_id(): void
    {
        $this->getJson('/api/v1/estado')->assertJsonPath('google_client_id', self::CLIENT_ID);

        config(['services.google.client_id' => '']);
        $this->getJson('/api/v1/estado')->assertJsonPath('google_client_id', null);
    }

    /** Sin GOOGLE_CLIENT_ID el botón no aparece y la API responde 503. */
    public function test_sin_configurar_no_hay_boton(): void
    {
        config(['services.google.client_id' => null]);

        $this->get('/ingresar')->assertOk()->assertDontSee('g_id_signin', false);
        $this->ingresarDesdeLaApp($this->token())->assertStatus(503)->assertJsonPath('codigo', 'google_no_configurado');
    }
}
