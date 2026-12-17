<?php

namespace Tests\Feature\Stock;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use Tests\TestCase;

/**
 * Productos: alta, modificación, baja y consulta (CU-18, CU-21).
 * Casos de prueba: CP-STK-01 (parte automática) y permisos de CP-SEG-02.
 */
class ProductosTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $carlos; // STOCK

    protected function setUp(): void
    {
        parent::setUp();
        $this->comedor = $this->crearComedor();
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock]);
    }

    private function url(string $resto = ''): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/productos{$resto}";
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Arroz largo fino',
            'categoria_id' => CategoriaProducto::where('nombre', 'Almacén')->value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'),
            'stock_minimo' => '10',
        ];
    }

    /** CP-STK-01 paso 1: alta sin stock inicial. */
    public function test_alta_de_producto_sin_stock(): void
    {
        $this->actingAs($this->carlos, 'sanctum')->postJson($this->url(), $this->datos())
            ->assertCreated()
            ->assertJsonPath('nombre', 'Arroz largo fino')
            ->assertJsonPath('unidad.codigo', 'kg')
            ->assertJsonPath('stock_actual', '0.000')
            ->assertJsonPath('stock_minimo', '10.000')
            ->assertJsonPath('indicador', 'sin_stock');

        $this->assertSame(0, Producto::first()->movimientos()->count());
    }

    public function test_alta_con_stock_inicial_crea_el_primer_movimiento(): void
    {
        $this->actingAs($this->carlos, 'sanctum')
            ->postJson($this->url(), $this->datos(['stock_inicial' => '25,5', 'fecha_vencimiento' => '2027-03-01']))
            ->assertCreated()
            ->assertJsonPath('stock_actual', '25.500')
            ->assertJsonPath('fecha_vencimiento', '2027-03-01')
            ->assertJsonPath('indicador', 'normal');

        $movimiento = Producto::first()->movimientos()->sole();
        $this->assertSame('inicial', $movimiento->tipo->value);
        $this->assertSame('25.500', $movimiento->saldo_resultante);
        $this->assertSame($this->carlos->id, $movimiento->usuario_id);
    }

    /** CP-STK-01 paso 3 y E2: mínimo negativo o con demasiados decimales. */
    public function test_cantidades_invalidas(): void
    {
        $this->actingAs($this->carlos, 'sanctum');

        $this->postJson($this->url(), $this->datos(['stock_minimo' => '-2']))
            ->assertStatus(422)->assertJsonValidationErrors('stock_minimo', 'errores');
        $this->postJson($this->url(), $this->datos(['stock_inicial' => '1.2345']))
            ->assertStatus(422)->assertJsonPath('errores.stock_inicial.0', 'el stock inicial puede tener como máximo 3 decimales.');
        $this->postJson($this->url(), $this->datos(['codigo_barras' => '12AB']))
            ->assertStatus(422)->assertJsonValidationErrors('codigo_barras', 'errores');
    }

    /** CU-18 E1: el código de barras no se repite en el comedor (en otro sí). */
    public function test_codigo_de_barras_repetido(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $this->postJson($this->url(), $this->datos(['nombre' => 'Puré de tomate', 'codigo_barras' => '7790070012345']))->assertCreated();

        $this->postJson($this->url(), $this->datos(['codigo_barras' => '7790070012345']))
            ->assertStatus(409)
            ->assertJsonPath('codigo', 'codigo_repetido')
            ->assertJsonPath('mensaje', 'Ese código ya es de Puré de tomate. ¿Querés registrar un ingreso?');

        $otro = $this->crearComedor();
        $this->actingAs($otro->propietario, 'sanctum')
            ->postJson("/api/v1/comedores/{$otro->id}/productos", $this->datos(['codigo_barras' => '7790070012345']))
            ->assertCreated();
    }

    /** CP-STK-01 paso 2: la unidad no cambia si ya hay movimientos; el stock nunca se edita. */
    public function test_modificar_producto(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $sinMovimientos = $this->postJson($this->url(), $this->datos())->json('id');
        $conMovimientos = $this->postJson($this->url(), $this->datos(['nombre' => 'Fideos', 'stock_inicial' => '5']))->json('id');
        $gramos = UnidadMedida::where('codigo', 'g')->value('id');

        $this->patchJson($this->url("/{$sinMovimientos}"), ['unidad_medida_id' => $gramos])
            ->assertOk()->assertJsonPath('unidad.codigo', 'g');

        // El producto es genérico: la marca va en sus códigos, no se edita acá.
        $this->patchJson($this->url("/{$sinMovimientos}"), ['marca' => 'Gallo'])
            ->assertStatus(422)->assertJsonValidationErrors('marca', 'errores');

        $this->patchJson($this->url("/{$conMovimientos}"), ['unidad_medida_id' => $gramos])
            ->assertStatus(422)->assertJsonPath('codigo', 'unidad_con_movimientos');

        $this->patchJson($this->url("/{$conMovimientos}"), ['stock_inicial' => '100'])
            ->assertStatus(422)->assertJsonValidationErrors('stock_inicial', 'errores');

        // Mandar stock_actual se ignora: no es un dato que se pueda escribir.
        $this->patchJson($this->url("/{$conMovimientos}"), ['stock_actual' => '999'])
            ->assertOk()->assertJsonPath('stock_actual', '5.000');
    }

    public function test_dar_de_baja_lo_saca_de_la_lista(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $id = $this->postJson($this->url(), $this->datos(['stock_inicial' => '3']))->json('id');

        $this->deleteJson($this->url("/{$id}"))->assertNoContent();
        $this->getJson($this->url())->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url("/{$id}"))->assertOk()->assertJsonPath('activo', false); // el historial se conserva
        $this->postJson($this->url("/{$id}/movimientos"), ['tipo' => 'compra', 'cantidad' => '1'])
            ->assertStatus(422)->assertJsonPath('codigo', 'producto_inactivo');
    }

    /** CU-21: búsqueda, filtros "stock bajo" y "por vencer", y paginado. */
    public function test_lista_con_filtros(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $this->postJson($this->url(), $this->datos(['nombre' => 'Arroz', 'stock_inicial' => '25']));
        $this->postJson($this->url(), $this->datos(['nombre' => 'Fideos', 'stock_inicial' => '8']));
        $this->postJson($this->url(), $this->datos(['nombre' => 'Leche', 'stock_minimo' => '1', 'stock_inicial' => '20',
            'fecha_vencimiento' => today()->addDays(3)->toDateString()]));

        $this->getJson($this->url())->assertOk()
            ->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.nombre', 'Arroz')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.pagina', 1);

        $this->getJson($this->url('?buscar=fid'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.nombre', 'Fideos');
        $this->getJson($this->url('?filtro=stock_bajo'))->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.indicador', 'bajo');
        $this->getJson($this->url('?filtro=por_vencer'))->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nombre', 'Leche')->assertJsonPath('data.0.por_vencer', true);
    }

    /** Búsqueda mientras se escribe: comienzo del nombre, de la marca o de otra palabra. */
    public function test_busqueda_por_comienzo_de_nombre_o_marca(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        // La marca es de cada código de barras (producto genérico).
        $this->postJson($this->url(), $this->datos(['nombre' => 'Arroz largo fino', 'marca' => 'Gallo', 'codigo_barras' => '7790070318992']));
        $this->postJson($this->url(), $this->datos(['nombre' => 'Aceite de girasol', 'marca' => 'Natura', 'codigo_barras' => '7791866001234']));
        $this->postJson($this->url(), $this->datos(['nombre' => 'Puré de tomate', 'marca' => 'Arcor', 'codigo_barras' => '7790580123456']));
        $this->postJson($this->url(), $this->datos(['nombre' => 'Fideos', 'marca' => 'Matarazzo', 'codigo_barras' => '7790070400000']));

        $nombres = fn (string $texto) => collect($this->getJson($this->url('?buscar='.urlencode($texto)))->assertOk()->json('data'))
            ->pluck('nombre')->all();

        // Una letra: primero los que empiezan así por el nombre, después por la marca.
        $this->assertSame(['Aceite de girasol', 'Arroz largo fino', 'Puré de tomate'], $nombres('a'));
        // Comienzo de otra palabra del nombre.
        $this->assertSame(['Puré de tomate'], $nombres('tom'));
        // Por la marca, sin importar mayúsculas.
        $this->assertSame(['Arroz largo fino'], $nombres('GAL'));
        // Lo que aparece en el medio de una palabra ya no cuenta ("rroz", "azzo").
        $this->assertSame([], $nombres('rroz'));
        $this->assertSame([], $nombres('azzo'));
        // Comienzo del código de barras.
        $this->assertSame(['Puré de tomate'], $nombres('77905'));
        // Los comodines de LIKE escritos a mano no traen todo.
        $this->assertSame([], $nombres('%'));
    }

    /** CP-SEG-02: quién puede cargar productos. */
    public function test_permisos_de_stock(): void
    {
        $lectura = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);
        $cocina = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
        $menu = $this->sumarAlComedor($this->comedor, [CodigoRol::Menu]);
        $id = $this->actingAs($this->carlos, 'sanctum')->postJson($this->url(), $this->datos(['stock_inicial' => '4']))->json('id');

        foreach ([$lectura, $cocina] as $persona) {
            $this->actingAs($persona, 'sanctum');
            $this->getJson($this->url())->assertOk();                         // ver: todos
            $this->getJson($this->url("/{$id}/movimientos"))->assertOk();
            $this->postJson($this->url(), $this->datos(['nombre' => 'X']))->assertForbidden();
            $this->patchJson($this->url("/{$id}"), ['nombre' => 'X'])->assertForbidden();
            $this->postJson($this->url("/{$id}/movimientos"), ['tipo' => 'compra', 'cantidad' => '1'])->assertForbidden();
        }

        // MENU: puede dar de alta un producto que falta, pero sin stock inicial.
        $this->actingAs($menu, 'sanctum');
        $this->postJson($this->url(), $this->datos(['nombre' => 'Orégano']))->assertCreated();
        $this->postJson($this->url(), $this->datos(['nombre' => 'Comino', 'stock_inicial' => '1']))->assertForbidden();
        $this->postJson($this->url("/{$id}/movimientos"), ['tipo' => 'compra', 'cantidad' => '1'])->assertForbidden();
    }

    /** CP-SEG-01: un producto de otro comedor no se ve ni se toca. */
    public function test_aislamiento_de_productos(): void
    {
        $otro = $this->crearComedor();
        $ajeno = $this->actingAs($otro->propietario, 'sanctum')
            ->postJson("/api/v1/comedores/{$otro->id}/productos", $this->datos(['stock_inicial' => '7']))->json('id');

        $this->actingAs($this->carlos, 'sanctum');
        $this->getJson($this->url("/{$ajeno}"))->assertNotFound();
        $this->getJson($this->url("/{$ajeno}/movimientos"))->assertNotFound();
        $this->postJson($this->url("/{$ajeno}/movimientos"), ['tipo' => 'merma', 'cantidad' => '7', 'observacion' => 'x'])->assertNotFound();
        $this->getJson("/api/v1/comedores/{$otro->id}/productos")->assertNotFound();

        $this->assertSame('7.000', Producto::find($ajeno)->stock_actual);
    }

    public function test_catalogos_incluyen_unidades_y_categorias(): void
    {
        $this->actingAs($this->carlos, 'sanctum')->getJson('/api/v1/catalogos')
            ->assertOk()
            ->assertJsonCount(6, 'unidades_medida')
            ->assertJsonPath('unidades_medida.0.codigo', 'kg')
            ->assertJsonCount(8, 'categorias_producto');
    }
}
