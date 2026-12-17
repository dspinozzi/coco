<?php

namespace Tests\Feature\Avisos;

use App\Enums\CodigoRol;
use App\Models\Comedor;
use App\Models\Dispositivo;
use App\Models\Usuario;
use App\Servicios\ServicioAvisos;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\PersonalAccessToken;
use Tests\TestCase;

/**
 * Notificaciones push (CU-32). Caso de prueba CP-NOT-04.
 *
 * No se sale a internet: se crean archivos de Firebase de prueba (con una
 * clave RSA generada acá) y se simulan las respuestas de Google y de FCM.
 */
class PushTest extends TestCase
{
    private string $carpeta;

    private Comedor $comedor;

    private Usuario $ana;

    private Usuario $lucia;

    /** Lo que responde FCM en cada prueba (por defecto, "enviado"). */
    private ?\Closure $respuestaFcm = null;

    protected function setUp(): void
    {
        parent::setUp();

        // Archivos de Firebase "de mentira" en una carpeta temporal.
        $this->carpeta = sys_get_temp_dir().'/coco-firebase-'.uniqid();
        mkdir($this->carpeta);
        openssl_pkey_export(openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]), $clave);
        file_put_contents("$this->carpeta/cuenta.json", json_encode([
            'type' => 'service_account', 'project_id' => 'coco-prueba',
            'client_email' => 'coco@coco-prueba.iam.gserviceaccount.com', 'private_key' => $clave,
        ]));
        file_put_contents("$this->carpeta/google-services.json", json_encode([
            'project_info' => ['project_number' => '123456789012', 'project_id' => 'coco-prueba'],
            'client' => [[
                'client_info' => ['mobilesdk_app_id' => '1:123456789012:android:abc123', 'android_client_info' => ['package_name' => 'ar.coco.app']],
                'api_key' => [['current_key' => 'AIzaPrueba']],
            ]],
        ]));
        config([
            'services.firebase.cuenta_de_servicio' => "$this->carpeta/cuenta.json",
            'services.firebase.google_services' => "$this->carpeta/google-services.json",
        ]);

        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'ya29.prueba', 'expires_in' => 3600]),
            'fcm.googleapis.com/*' => fn () => $this->respuestaFcm
                ? ($this->respuestaFcm)()
                : Http::response(['name' => 'projects/coco-prueba/messages/1']),
        ]);

        $this->ana = Usuario::factory()->create();
        $this->comedor = $this->crearComedor($this->ana, ['nombre' => 'Rayito de Sol']);
        $this->lucia = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob("$this->carpeta/*"));
        rmdir($this->carpeta);
        parent::tearDown();
    }

    /** La app de Lucía inicia sesión y registra su celular. Devuelve el token de Sanctum. */
    private function registrarCelular(Usuario $usuario, string $tokenPush): string
    {
        $token = $usuario->createToken('Motorola')->plainTextToken;
        // Entre pedidos de una misma prueba Laravel recuerda al usuario
        // anterior; se "olvida" para que cada celular use su propio token.
        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/dispositivos', ['token_push' => $tokenPush])->assertNoContent();

        return $token;
    }

    private function avisoManual(): void
    {
        app(ServicioAvisos::class)->enviarManual($this->comedor, $this->ana, 'Llegó la donación', 'Hay 20 kg de arroz', usuarios: [$this->lucia->id]);
    }

    private function pushEnviados(): array
    {
        return Http::recorded(fn (Request $pedido) => str_contains($pedido->url(), 'fcm.googleapis.com'))->all();
    }

    /** Paso 1 y 2 de CP-NOT-04: registrar el celular y recibir el aviso. */
    public function test_aviso_llega_como_push_al_celular_registrado(): void
    {
        $this->registrarCelular($this->lucia, 'token-de-lucia');
        $this->assertSame(1, Dispositivo::where('usuario_id', $this->lucia->id)->count());

        $this->avisoManual();

        Http::assertSent(fn (Request $pedido) => $pedido->url() === 'https://fcm.googleapis.com/v1/projects/coco-prueba/messages:send'
            && $pedido->hasHeader('Authorization', 'Bearer ya29.prueba')
            && $pedido['message']['token'] === 'token-de-lucia'
            && $pedido['message']['data']['titulo'] === 'Llegó la donación'
            && $pedido['message']['data']['comedor'] === 'Rayito de Sol'
            && $pedido['message']['android']['priority'] === 'high');
        $this->assertNotNull(Dispositivo::first()->ultimo_uso_at);
    }

    /** El mismo celular pasa a quien lo registró último (otra persona entró en ese teléfono). */
    public function test_mismo_celular_cambia_de_duenio(): void
    {
        $this->registrarCelular($this->ana, 'celular-compartido');
        $this->registrarCelular($this->lucia, 'celular-compartido');

        $this->assertSame(1, Dispositivo::count());
        $this->assertSame($this->lucia->id, Dispositivo::first()->usuario_id);
    }

    /** Paso 3: cerrar sesión en la app (o vencer la sesión) corta los push. */
    public function test_sin_sesion_viva_no_hay_push(): void
    {
        $token = $this->registrarCelular($this->lucia, 'token-de-lucia');
        $this->withToken($token)->deleteJson('/api/v1/sesiones/actual')->assertNoContent();
        $this->assertSame(0, Dispositivo::count(), 'se borró junto con el token');

        // Otro celular con la sesión vencida (8 días sin abrir la app).
        $this->registrarCelular($this->lucia, 'tablet-de-lucia');
        PersonalAccessToken::query()->update(['last_used_at' => now()->subDays(8)]);

        $this->avisoManual();
        $this->assertSame([], $this->pushEnviados());
    }

    /** Paso 4 (CU-32 E1): Firebase dice que el token ya no existe → se borra. */
    public function test_token_dado_de_baja_se_borra(): void
    {
        $this->respuestaFcm = fn () => Http::response(['error' => [
            'status' => 'NOT_FOUND', 'details' => [['errorCode' => 'UNREGISTERED']],
        ]], 404);
        $this->registrarCelular($this->lucia, 'app-desinstalada');

        $this->avisoManual();

        $this->assertSame(0, Dispositivo::count());
    }

    /** CU-32 E2: si FCM falla, el aviso igual queda en la bandeja y nada se corta. */
    public function test_si_firebase_falla_el_aviso_queda_en_la_bandeja(): void
    {
        $this->respuestaFcm = fn () => Http::response('error', 503);
        $this->registrarCelular($this->lucia, 'token-de-lucia');

        $this->avisoManual();

        $this->assertDatabaseHas('notificacion_destinatarios', ['usuario_id' => $this->lucia->id, 'leida_at' => null]);
        $this->assertSame(1, Dispositivo::count(), 'un error temporal no borra el celular');
    }

    /** La app obtiene los datos de Firebase del servidor; sin archivos, no hay push. */
    public function test_estado_informa_firebase_y_sin_archivos_no_se_manda_nada(): void
    {
        $this->getJson('/api/v1/estado')->assertJsonPath('firebase', [
            'project_id' => 'coco-prueba',
            'app_id' => '1:123456789012:android:abc123',
            'api_key' => 'AIzaPrueba',
            'sender_id' => '123456789012',
        ]);

        $this->registrarCelular($this->lucia, 'token-de-lucia');
        config(['services.firebase.cuenta_de_servicio' => '/no/existe.json']);
        $this->getJson('/api/v1/estado')->assertJsonPath('firebase', null);

        $this->avisoManual();
        $this->assertSame([], $this->pushEnviados());
    }

    /** La web (sesión con cookie) no puede registrar un celular. */
    public function test_la_web_no_registra_celulares(): void
    {
        $this->actingAs($this->lucia)->postJson('/api/v1/dispositivos', ['token_push' => 'x'])->assertStatus(422);
    }
}
