<?php

namespace Tests\Feature\Postits;

use App\Enums\CodigoRol;
use App\Models\Comedor;
use App\Models\Postit;
use App\Models\Usuario;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Tablero de post-its por la API (CU-26). Casos CP-NOT-02 y el de
 * seguridad del texto con <script> (CP-SEG). Hoy es el martes 16/03/2027.
 */
class PostitsTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $ana;     // ADMIN

    private Usuario $lucia;   // COCINA

    private Usuario $carlos;  // STOCK

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-16 10:00'));
        $this->comedor = $this->crearComedor();
        $this->ana = $this->comedor->propietario;
        $this->lucia = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock]);
    }

    private function url(string $resto = ''): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/postits{$resto}";
    }

    /** CP-NOT-02 paso 1: pegar un post-it; aparece arriba con autor y fecha. */
    public function test_pegar_y_ver_el_tablero(): void
    {
        $this->actingAs($this->lucia, 'sanctum');
        $this->postJson($this->url(), ['texto' => '  El jueves viene el camión  ', 'color' => 'verde'])
            ->assertCreated()
            ->assertJsonPath('texto', 'El jueves viene el camión')
            ->assertJsonPath('color', 'verde')
            ->assertJsonPath('autor', $this->lucia->nombreCompleto())
            ->assertJsonPath('rol_destino', null)
            ->assertJsonPath('puedo_archivar', true);
        $this->postJson($this->url(), ['texto' => 'Faltan bolsas'])->assertCreated()->assertJsonPath('color', 'amarillo');

        // Lo ven todos, del más nuevo al más viejo.
        $this->actingAs($this->carlos, 'sanctum');
        $this->getJson($this->url())->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.texto', 'Faltan bolsas')
            ->assertJsonPath('data.1.puedo_archivar', false);
    }

    /** CU-26 E1: texto vacío, muy largo, color inventado o "mostrar hasta" pasado. */
    public function test_datos_invalidos(): void
    {
        $this->actingAs($this->lucia, 'sanctum');
        $this->postJson($this->url(), ['texto' => '   '])->assertStatus(422);
        $this->postJson($this->url(), ['texto' => str_repeat('a', 301)])->assertStatus(422)->assertJsonValidationErrors('texto', 'errores');
        $this->postJson($this->url(), ['texto' => 'Hola', 'color' => 'violeta'])->assertStatus(422)->assertJsonValidationErrors('color', 'errores');
        $this->postJson($this->url(), ['texto' => 'Hola', 'vence_el' => '2027-03-15'])
            ->assertStatus(422)->assertJsonPath('codigo', 'vence_en_el_pasado');
        // Hoy sí se puede: se muestra durante todo el día.
        $this->postJson($this->url(), ['texto' => 'Hola', 'vence_el' => '2027-03-16'])->assertCreated();
    }

    /** "Para quién": un post-it para Cocina lo ven Cocina, su autor y el ADMIN; Stock no. */
    public function test_post_it_para_un_rol(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $this->postJson($this->url(), ['texto' => 'Usen primero el arroz abierto', 'rol_destino' => 'COCINA'])
            ->assertCreated()->assertJsonPath('rol_destino', 'COCINA')->assertJsonPath('rol_destino_nombre', 'Cocinero');
        $this->actingAs($this->ana, 'sanctum');
        $this->postJson($this->url(), ['texto' => 'Reunión de equipo el viernes', 'rol_destino' => 'MENU'])->assertCreated();

        $this->actingAs($this->lucia, 'sanctum');
        $this->getJson($this->url())->assertJsonCount(1, 'data')->assertJsonPath('data.0.texto', 'Usen primero el arroz abierto');
        $this->actingAs($this->carlos, 'sanctum'); // es el autor del de Cocina
        $this->getJson($this->url())->assertJsonCount(1, 'data');
        $this->actingAs($this->ana, 'sanctum');    // el ADMIN ve todos
        $this->getJson($this->url())->assertJsonCount(2, 'data');
    }

    /** Un post-it vencido deja de mostrarse solo (no se borra). */
    public function test_vencido_no_se_muestra(): void
    {
        $this->actingAs($this->lucia, 'sanctum');
        $this->postJson($this->url(), ['texto' => 'Hoy cerramos temprano', 'vence_el' => '2027-03-16'])->assertCreated();
        $this->getJson($this->url())->assertJsonCount(1, 'data');

        $this->travelTo(Carbon::parse('2027-03-17 08:00'));
        $this->getJson($this->url())->assertJsonCount(0, 'data');
        $this->assertSame(1, Postit::count());
    }

    /** CP-NOT-02 paso 2 y CU-26 FA1: sacar del tablero lo archiva; solo el autor o el ADMIN. */
    public function test_sacar_del_tablero(): void
    {
        $this->actingAs($this->lucia, 'sanctum');
        $de_lucia = $this->postJson($this->url(), ['texto' => 'Nota de Lucía'])->json('id');
        $otra = $this->postJson($this->url(), ['texto' => 'Otra nota'])->json('id');

        // Carlos no es el autor ni ADMIN.
        $this->actingAs($this->carlos, 'sanctum');
        $this->deleteJson($this->url("/{$de_lucia}"))->assertForbidden()->assertJsonPath('codigo', 'sin_permiso');

        // La autora lo saca: queda archivado, con quién y cuándo.
        $this->actingAs($this->lucia, 'sanctum');
        $this->deleteJson($this->url("/{$de_lucia}"))->assertNoContent();
        $postit = Postit::find($de_lucia);
        $this->assertSame($this->lucia->id, $postit->archivado_por);
        $this->assertNotNull($postit->archivado_at);
        // Tocar "Sacar" de nuevo no es un error ni cambia quién lo sacó.
        $this->deleteJson($this->url("/{$de_lucia}"))->assertNoContent();

        // El ADMIN puede sacar el de otra persona.
        $this->actingAs($this->ana, 'sanctum');
        $this->deleteJson($this->url("/{$otra}"))->assertNoContent();
        $this->assertSame($this->ana->id, Postit::find($otra)->archivado_por);
        $this->getJson($this->url())->assertJsonCount(0, 'data');
    }

    /** Solo lectura ve el tablero pero no pega; otro comedor no ve nada (RN-01). */
    public function test_permisos(): void
    {
        $jorge = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);
        $this->actingAs($this->lucia, 'sanctum');
        $id = $this->postJson($this->url(), ['texto' => 'Para todos'])->json('id');

        $this->actingAs($jorge, 'sanctum');
        $this->getJson($this->url())->assertOk()->assertJsonCount(1, 'data');
        $this->postJson($this->url(), ['texto' => 'Hola'])->assertForbidden();

        // Un post-it de otro comedor no se puede tocar desde este (404, no 403).
        $otro = $this->crearComedor();
        $this->actingAs($otro->propietario, 'sanctum');
        $this->deleteJson("/api/v1/comedores/{$otro->id}/postits/{$id}")->assertNotFound();
        $this->assertNull(Postit::find($id)->archivado_at);
    }
}
