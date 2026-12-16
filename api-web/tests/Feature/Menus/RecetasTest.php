<?php

namespace Tests\Feature\Menus;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use Tests\TestCase;

/**
 * Recetas (CU-01, RN-02). Casos de prueba: CP-MEN-01 (como prueba de la
 * API) y CP-MEN-02.
 */
class RecetasTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $planificadora;

    /** @var array<string, int> nombre => id */
    private array $productos = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->comedor = $this->crearComedor();
        $this->planificadora = $this->sumarAlComedor($this->comedor, [CodigoRol::Menu]);
        $this->actingAs($this->planificadora, 'sanctum');

        foreach (['Lentejas' => 'kg', 'Cebolla' => 'kg', 'Zanahoria' => 'kg', 'Puré de tomate' => 'u'] as $nombre => $unidad) {
            $this->productos[$nombre] = $this->comedor->productos()->forceCreate([
                'comedor_id' => $this->comedor->id,
                'nombre' => $nombre,
                'categoria_id' => CategoriaProducto::value('id'),
                'unidad_medida_id' => UnidadMedida::where('codigo', $unidad)->value('id'),
                'stock_minimo' => '0',
            ])->id;
        }
    }

    private function url(string $resto = ''): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/recetas{$resto}";
    }

    private function guiso(array $cambios = []): array
    {
        return $cambios + [
            'nombre' => 'Guiso de lentejas',
            'porciones_base' => 80,
            'ingredientes' => [
                ['producto_id' => $this->productos['Lentejas'], 'cantidad' => '5'],
                ['producto_id' => $this->productos['Cebolla'], 'cantidad' => '3'],
                ['producto_id' => $this->productos['Zanahoria'], 'cantidad' => '2,5'],
                ['producto_id' => $this->productos['Puré de tomate'], 'cantidad' => '4'],
            ],
        ];
    }

    /** CP-MEN-01: crear, ver, listar con búsqueda, modificar y desactivar. */
    public function test_ciclo_de_vida_de_una_receta(): void
    {
        $id = $this->postJson($this->url(), $this->guiso())
            ->assertCreated()
            ->assertJsonPath('nombre', 'Guiso de lentejas')
            ->assertJsonPath('ingredientes.2.cantidad', '2.500')
            ->assertJsonPath('ingredientes.3.unidad', 'u')
            ->json('id');

        $this->getJson($this->url('?buscar=lent'))->assertOk()->assertJsonCount(1, 'data');
        $this->getJson($this->url('?buscar=arroz'))->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($this->url("/{$id}"))->assertOk()->assertJsonPath('menus_futuros', 0);

        // Modificar: la lista de ingredientes se reemplaza completa.
        $this->putJson($this->url("/{$id}"), $this->guiso([
            'porciones_base' => 100,
            'ingredientes' => [['producto_id' => $this->productos['Lentejas'], 'cantidad' => '6']],
        ]))->assertOk()->assertJsonPath('porciones_base', 100)->assertJsonCount(1, 'ingredientes');

        $this->deleteJson($this->url("/{$id}"))->assertNoContent();
        $this->getJson($this->url())->assertOk()->assertJsonCount(0, 'data');
    }

    /** CP-MEN-02: las reglas de RN-02. */
    public function test_receta_invalida(): void
    {
        $this->postJson($this->url(), $this->guiso())->assertCreated();

        // 1. Nombre repetido (sin importar mayúsculas).
        $this->postJson($this->url(), $this->guiso(['nombre' => 'GUISO DE LENTEJAS']))
            ->assertStatus(422)->assertJsonPath('codigo', 'nombre_repetido');
        // 2. Sin ingredientes.
        $this->postJson($this->url(), $this->guiso(['nombre' => 'Polenta', 'ingredientes' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('ingredientes', 'errores');
        // 3. Rinde 0.
        $this->postJson($this->url(), $this->guiso(['nombre' => 'Polenta', 'porciones_base' => 0]))
            ->assertStatus(422)->assertJsonValidationErrors('porciones_base', 'errores');
        // 4. Un ingrediente repetido.
        $this->postJson($this->url(), $this->guiso(['nombre' => 'Polenta', 'ingredientes' => [
            ['producto_id' => $this->productos['Cebolla'], 'cantidad' => '1'],
            ['producto_id' => $this->productos['Cebolla'], 'cantidad' => '2'],
        ]]))->assertStatus(422)->assertJsonPath('codigo', 'ingrediente_repetido');
        // Cantidad cero.
        $this->postJson($this->url(), $this->guiso(['nombre' => 'Polenta', 'ingredientes' => [
            ['producto_id' => $this->productos['Cebolla'], 'cantidad' => '0'],
        ]]))->assertStatus(422)->assertJsonValidationErrors('ingredientes.0.cantidad', 'errores');
    }

    /** Un producto de otro comedor no puede ser ingrediente (aislamiento, SEG-06). */
    public function test_ingrediente_de_otro_comedor(): void
    {
        $otro = $this->crearComedor();
        $ajeno = Producto::forceCreate([
            'comedor_id' => $otro->id, 'nombre' => 'Arroz', 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_minimo' => '0',
        ]);

        $this->postJson($this->url(), $this->guiso(['ingredientes' => [['producto_id' => $ajeno->id, 'cantidad' => '1']]]))
            ->assertStatus(422)->assertJsonPath('codigo', 'producto_invalido');
    }

    /** Permisos: COCINA también edita recetas (S-1); STOCK y LECTURA solo miran. */
    public function test_permisos_de_recetas(): void
    {
        $id = $this->postJson($this->url(), $this->guiso())->assertCreated()->json('id');

        $cocinero = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
        $this->actingAs($cocinero, 'sanctum')
            ->putJson($this->url("/{$id}"), $this->guiso(['porciones_base' => 90]))->assertOk();

        $lectura = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);
        $this->actingAs($lectura, 'sanctum')->getJson($this->url("/{$id}"))->assertOk();
        $this->actingAs($lectura, 'sanctum')->postJson($this->url(), $this->guiso(['nombre' => 'Otra']))->assertForbidden();

        // Alguien de otro comedor ni siquiera ve que existe.
        $ajeno = Usuario::factory()->create();
        $this->actingAs($ajeno, 'sanctum')->getJson($this->url("/{$id}"))->assertNotFound();
    }
}
