<?php

namespace Tests\Feature\Gastos;

use App\Enums\CodigoRol;
use App\Models\CategoriaGasto;
use App\Models\Comedor;
use App\Models\Gasto;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Gastos y donaciones en dinero por la API (CU-27 a CU-29, RN-17, S-20,
 * SEG-13). Casos CP-GAS-01 a CP-GAS-06 de 09-casos-de-prueba.md: hoy es el
 * martes 16/03/2027.
 */
class GastosTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $ana;

    private Usuario $jorge;

    private int $alimentos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-16 10:00'));
        Storage::fake('local');

        $this->comedor = $this->crearComedor();
        $this->ana = $this->comedor->propietario;
        $this->jorge = $this->sumarAlComedor($this->comedor, [CodigoRol::Gastos]);
        $this->alimentos = $this->comedor->categoriasGasto()->where('nombre', 'Alimentos')->value('id');
        $this->actingAs($this->jorge, 'sanctum');
    }

    private function url(string $resto = 'gastos'): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/{$resto}";
    }

    private function gasto(array $datos = []): array
    {
        return $datos + ['tipo' => 'gasto', 'categoria_id' => $this->alimentos, 'fecha' => '2027-03-16',
            'monto' => '18500', 'descripcion' => 'Verdulería Don José'];
    }

    /** CP-GAS-01: cargar un gasto; devuelve lo gastado en el mes. */
    public function test_cargar_gasto(): void
    {
        $this->postJson($this->url(), $this->gasto(['fecha' => '2027-03-02', 'monto' => '1000.50']));

        $this->postJson($this->url(), $this->gasto())->assertCreated()
            ->assertJsonPath('data.monto', '18500.00')
            ->assertJsonPath('data.categoria', 'Alimentos')
            ->assertJsonPath('data.registrado_por', $this->jorge->nombreCompleto())
            ->assertJsonPath('data.editable', true)
            ->assertJsonPath('data.tiene_comprobante', false)
            ->assertJsonPath('total_gastado_mes', '19500.50');

        // E1 y E2: monto 0, sin categoría, fecha futura.
        $this->postJson($this->url(), $this->gasto(['monto' => '0']))->assertStatus(422)->assertJsonPath('codigo', 'monto_invalido');
        $this->postJson($this->url(), $this->gasto(['categoria_id' => null]))->assertStatus(422)->assertJsonPath('codigo', 'categoria_invalida');
        $this->postJson($this->url(), $this->gasto(['fecha' => '2027-03-17']))->assertStatus(422)->assertJsonPath('codigo', 'fecha_futura');
        // Una categoría de otro comedor no sirve.
        $otra = $this->crearComedor()->categoriasGasto()->value('id');
        $this->postJson($this->url(), $this->gasto(['categoria_id' => $otra]))->assertStatus(422)->assertJsonPath('codigo', 'categoria_invalida');
    }

    /** CP-GAS-02: la donación en dinero va aparte; con categoría, error. */
    public function test_donacion_en_dinero_separada(): void
    {
        $this->postJson($this->url(), $this->gasto(['monto' => '412300']))->assertCreated();
        $this->postJson($this->url(), ['tipo' => 'donacion', 'fecha' => '2027-03-10', 'monto' => '100000', 'donante' => 'Asociación Vecinal'])
            ->assertCreated()->assertJsonPath('data.donante', 'Asociación Vecinal')->assertJsonPath('data.categoria', null);
        $this->postJson($this->url(), ['tipo' => 'donacion', 'fecha' => '2027-03-10', 'monto' => '5000', 'categoria_id' => $this->alimentos])
            ->assertStatus(422)->assertJsonPath('codigo', 'categoria_invalida');

        $this->getJson($this->url('gastos/resumen?anio=2027&mes=3'))->assertOk()
            ->assertJsonPath('total_gastado', '412300.00')
            ->assertJsonPath('total_donado', '100000.00')
            ->assertJsonPath('por_categoria.0.categoria', 'Alimentos')
            ->assertJsonPath('por_categoria.0.porcentaje', 100);
    }

    /** CU-29: resumen y lista del mes, por categoría de mayor a menor. */
    public function test_resumen_y_lista_del_mes(): void
    {
        $gas = $this->comedor->categoriasGasto()->where('nombre', 'Gas y servicios')->value('id');
        $this->postJson($this->url(), $this->gasto(['monto' => '30000']));
        $this->postJson($this->url(), $this->gasto(['categoria_id' => $gas, 'monto' => '15000', 'descripcion' => 'Garrafa']));
        $this->postJson($this->url(), $this->gasto(['fecha' => '2027-02-20', 'monto' => '999']));

        $this->getJson($this->url('gastos/resumen?anio=2027&mes=3'))->assertOk()
            ->assertJsonPath('total_gastado', '45000.00')
            ->assertJsonPath('por_categoria.1.categoria', 'Gas y servicios')
            ->assertJsonPath('por_categoria.1.porcentaje', 33.3);
        $this->getJson($this->url('gastos?anio=2027&mes=3'))->assertOk()->assertJsonCount(2, 'data');
        $this->getJson($this->url('gastos?anio=2027&mes=2'))->assertOk()->assertJsonCount(1, 'data');
    }

    /** S-20: corregir y borrar hasta un mes atrás; GASTOS solo lo propio, ADMIN todo. */
    public function test_corregir_y_borrar(): void
    {
        $id = $this->postJson($this->url(), $this->gasto(['fecha' => '2027-02-20']))->json('data.id');
        $viejo = Gasto::forceCreate([
            'comedor_id' => $this->comedor->id, 'tipo' => 'gasto', 'categoria_gasto_id' => $this->alimentos,
            'fecha' => '2027-02-10', 'monto' => '500', 'registrado_por' => $this->jorge->id,
        ]);

        // CP-GAS-01 pasos 3 y 4.
        $this->patchJson($this->url("gastos/{$id}"), ['monto' => '20000'])->assertOk()->assertJsonPath('monto', '20000.00');
        $this->patchJson($this->url("gastos/{$viejo->id}"), ['monto' => '600'])->assertStatus(409)->assertJsonPath('codigo', 'mes_cerrado');
        // Tampoco se carga uno nuevo en un mes ya cerrado.
        $this->postJson($this->url(), $this->gasto(['fecha' => '2027-02-10']))->assertStatus(422)->assertJsonPath('codigo', 'mes_cerrado');
        // El tipo no se cambia al corregir.
        $this->patchJson($this->url("gastos/{$id}"), ['tipo' => 'donacion'])->assertStatus(422);

        // Otra persona de GASTOS no corrige lo de Jorge; el Administrador sí.
        $otro = $this->sumarAlComedor($this->comedor, [CodigoRol::Gastos]);
        $this->actingAs($otro, 'sanctum')->patchJson($this->url("gastos/{$id}"), ['monto' => '1'])->assertForbidden();
        $this->getJson($this->url('gastos?anio=2027&mes=2'))->assertJsonPath('data.0.editable', false);
        $this->actingAs($this->ana, 'sanctum')->deleteJson($this->url("gastos/{$id}"))->assertNoContent();
        $this->assertNull(Gasto::find($id));
    }

    /** CP-GAS-04: foto del comprobante (tipo, tamaño, disco privado y acceso). */
    public function test_foto_del_comprobante(): void
    {
        $this->post($this->url(), $this->gasto(['foto_comprobante' => UploadedFile::fake()->create('ticket.pdf', 100, 'application/pdf')]),
            ['Accept' => 'application/json'])->assertStatus(422)->assertJsonValidationErrors('foto_comprobante', 'errores');
        $this->post($this->url(), $this->gasto(['foto_comprobante' => UploadedFile::fake()->image('ticket.jpg')->size(7000)]),
            ['Accept' => 'application/json'])->assertStatus(422);

        $id = $this->post($this->url(), $this->gasto(['foto_comprobante' => UploadedFile::fake()->image('ticket.jpg')->size(1000)]),
            ['Accept' => 'application/json'])->assertCreated()->assertJsonPath('data.tiene_comprobante', true)->json('data.id');
        $ruta = Gasto::find($id)->foto_comprobante;
        $this->assertStringStartsWith("comprobantes/{$this->comedor->id}/", $ruta);
        $this->assertStringNotContainsString('ticket', $ruta); // nombre aleatorio
        Storage::disk('local')->assertExists($ruta);

        $this->get($this->url("gastos/{$id}/comprobante"))->assertOk();
        // Lucía (COCINA) no la ve.
        $lucia = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
        $this->actingAs($lucia, 'sanctum')->getJson($this->url("gastos/{$id}/comprobante"))->assertForbidden();
        // Al borrar el gasto se borra la foto.
        $this->actingAs($this->jorge, 'sanctum')->deleteJson($this->url("gastos/{$id}"))->assertNoContent();
        Storage::disk('local')->assertMissing($ruta);
    }

    /** CP-GAS-05: Solo lectura (y Cocina) no ven los gastos; un gasto de otro comedor da 404. */
    public function test_permisos(): void
    {
        $lectura = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);
        $this->actingAs($lectura, 'sanctum');
        $this->getJson($this->url('gastos/resumen'))->assertForbidden();
        $this->getJson($this->url('gastos'))->assertForbidden();
        $this->postJson($this->url(), $this->gasto())->assertForbidden();

        $otro = $this->crearComedor();
        $ajeno = Gasto::forceCreate([
            'comedor_id' => $otro->id, 'tipo' => 'gasto', 'categoria_gasto_id' => $otro->categoriasGasto()->value('id'),
            'fecha' => '2027-03-16', 'monto' => '500', 'registrado_por' => $otro->propietario_id,
        ]);
        $this->actingAs($this->ana, 'sanctum')->patchJson($this->url("gastos/{$ajeno->id}"), ['monto' => '1'])->assertNotFound();
    }

    /** CP-GAS-06 (CU-28): agregar, renombrar y desactivar categorías; solo ADMIN. */
    public function test_categorias(): void
    {
        $this->getJson($this->url('categorias-gasto'))->assertOk()->assertJsonCount(6, 'data');
        $this->postJson($this->url('categorias-gasto'), ['nombre' => 'Mantenimiento'])->assertForbidden();

        $this->actingAs($this->ana, 'sanctum');
        $id = $this->postJson($this->url('categorias-gasto'), ['nombre' => 'Mantenimiento'])->assertCreated()->json('id');
        $this->postJson($this->url('categorias-gasto'), ['nombre' => 'alimentos'])->assertStatus(422)->assertJsonPath('codigo', 'categoria_repetida');
        $this->patchJson($this->url("categorias-gasto/{$id}"), ['nombre' => 'Arreglos'])->assertOk()->assertJsonPath('nombre', 'Arreglos');

        // Una categoría desactivada no se ofrece para cargar, pero sigue en el resumen del mes.
        $this->postJson($this->url(), $this->gasto(['categoria_id' => $id, 'monto' => '700']))->assertCreated();
        $this->patchJson($this->url("categorias-gasto/{$id}"), ['activo' => false])->assertOk()->assertJsonPath('activo', false);
        $this->postJson($this->url(), $this->gasto(['categoria_id' => $id]))->assertStatus(422);
        $this->getJson($this->url('gastos/resumen'))->assertJsonPath('por_categoria.0.categoria', 'Arreglos');

        // E2: no se puede quedar sin categorías activas.
        CategoriaGasto::where('comedor_id', $this->comedor->id)->where('id', '!=', $this->alimentos)->update(['activo' => false]);
        $this->patchJson($this->url("categorias-gasto/{$this->alimentos}"), ['activo' => false])
            ->assertStatus(422)->assertJsonPath('codigo', 'ultima_categoria');
    }

    /** CU-29 FA1: CSV para Excel en español (";", coma decimal, BOM, CRLF). */
    public function test_exportar_csv(): void
    {
        $this->postJson($this->url(), $this->gasto(['monto' => '18500.5', 'descripcion' => 'Verdulería; Don José']));
        $this->postJson($this->url(), ['tipo' => 'donacion', 'fecha' => '2027-03-10', 'monto' => '100000', 'donante' => 'Parroquia']);

        $respuesta = $this->get($this->url('reportes/gastos?anio=2027&mes=3&formato=csv'))->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('coco-gastos-', $respuesta->headers->get('Content-Disposition'));
        $csv = $respuesta->getContent();
        $this->assertStringStartsWith("\u{FEFF}Fecha;Tipo;Categoría", $csv);
        $this->assertStringContainsString('16/03/2027;Gasto;Alimentos;"Verdulería; Don José";;18500,50;', $csv);
        $this->assertStringContainsString('10/03/2027;Donación;;;Parroquia;100000,00;', $csv);
        $this->assertStringContainsString("Total gastado;;;;;18500,50\r\n", $csv);
        $this->assertStringContainsString("Total donado;;;;;100000,00\r\n", $csv);
    }
}
