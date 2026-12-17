<?php

namespace Tests\Feature\Stock;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\RecetaIngrediente;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioRecetas;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

/**
 * Productos genéricos con varios códigos de barras (decisión del 17/12):
 * "¿Qué producto es?" al escanear un código nuevo, asociar códigos, marca en
 * el ingreso y unir productos duplicados.
 */
class ProductosGenericosTest extends TestCase
{
    private const GALLO = '7790070318992';

    private const MOLINOS = '7790580120083';

    private Comedor $comedor;

    private Usuario $ana;

    private Usuario $carlos;

    private Usuario $marta;

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('open-food-facts');
        $this->comedor = $this->crearComedor();
        $this->ana = $this->comedor->propietario;
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock]);
        $this->marta = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
    }

    private function url(string $resto = ''): string
    {
        return "/api/v1/comedores/{$this->comedor->id}{$resto}";
    }

    /** Crea un producto por la API (como lo haría la app) y devuelve su id. */
    private function crear(string $nombre, array $mas = []): int
    {
        return $this->actingAs($this->carlos, 'sanctum')->postJson($this->url('/productos'), $mas + [
            'nombre' => $nombre,
            'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'),
            'stock_minimo' => '1',
        ])->assertCreated()->json('id');
    }

    public function test_escanear_un_codigo_nuevo_sugiere_productos_parecidos(): void
    {
        $arroz = $this->crear('Arroz largo fino', ['codigo_barras' => self::GALLO, 'marca' => 'Gallo']);
        $this->crear('Fideos tirabuzón');
        Http::fake(['world.openfoodfacts.org/*' => Http::response(['status' => 1, 'product' => [
            'product_name_es' => 'Arroz largo fino Molinos Ala', 'brands' => 'Molinos Ala',
        ]])]);

        $this->actingAs($this->carlos, 'sanctum')->getJson($this->url('/escaneos/'.self::MOLINOS))->assertOk()
            ->assertJsonPath('encontrado_en', 'open_food_facts')
            ->assertJsonPath('producto', null)
            ->assertJsonCount(1, 'parecidos')
            ->assertJsonPath('parecidos.0.id', $arroz)
            ->assertJsonPath('parecidos.0.marcas', 'Gallo');
    }

    public function test_asociar_otra_marca_al_mismo_producto(): void
    {
        $arroz = $this->crear('Arroz largo fino', ['codigo_barras' => self::GALLO, 'marca' => 'Gallo', 'stock_inicial' => '5']);

        // "¿Qué producto es?" → Arroz largo fino.
        $this->postJson($this->url("/productos/{$arroz}/codigos"), ['codigo_barras' => self::MOLINOS, 'marca' => 'Molinos Ala'])
            ->assertCreated()->assertJsonPath('marca', 'Molinos Ala');

        // Desde ahora ese código abre el mismo producto, con un solo stock.
        $this->getJson($this->url('/escaneos/'.self::MOLINOS))->assertOk()
            ->assertJsonPath('encontrado_en', 'comedor')
            ->assertJsonPath('producto.id', $arroz)
            ->assertJsonPath('producto.stock_actual', '5.000')
            ->assertJsonPath('producto.marcas', 'Gallo, Molinos Ala')
            ->assertJsonPath('marca', 'Molinos Ala');

        // Un código es de un solo producto del comedor.
        $fideos = $this->crear('Fideos');
        $this->postJson($this->url("/productos/{$fideos}/codigos"), ['codigo_barras' => self::MOLINOS])
            ->assertStatus(409)->assertJsonPath('codigo', 'codigo_repetido');

        // Quien cocina no asocia códigos.
        $this->actingAs($this->marta, 'sanctum')
            ->postJson($this->url("/productos/{$arroz}/codigos"), ['codigo_barras' => '7790000000017'])->assertForbidden();

        // Quitar un código asociado por error; el stock no cambia.
        $codigo = Producto::find($arroz)->codigos()->where('codigo_barras', self::MOLINOS)->value('id');
        $this->actingAs($this->carlos, 'sanctum')->deleteJson($this->url("/productos/{$arroz}/codigos/{$codigo}"))->assertNoContent();
        $this->getJson($this->url("/productos/{$arroz}"))->assertJsonCount(1, 'codigos')->assertJsonPath('stock_actual', '5.000');
        // Un código de otro producto no se puede borrar por esta ruta.
        $otro = Producto::find($arroz)->codigos()->value('id');
        $this->deleteJson($this->url("/productos/{$fideos}/codigos/{$otro}"))->assertNotFound();
    }

    public function test_el_ingreso_guarda_la_marca(): void
    {
        $arroz = $this->crear('Arroz largo fino');
        $this->actingAs($this->carlos, 'sanctum')
            ->postJson($this->url("/productos/{$arroz}/movimientos"), ['tipo' => 'donacion', 'cantidad' => '3', 'marca' => 'Molinos Ala'])
            ->assertCreated()->assertJsonPath('marca', 'Molinos Ala');

        // En una merma la marca no tiene sentido y no se guarda.
        $this->postJson($this->url("/productos/{$arroz}/movimientos"), ['tipo' => 'merma', 'cantidad' => '1', 'marca' => 'X', 'observacion' => 'Bolsa rota'])
            ->assertCreated()->assertJsonPath('marca', null);
    }

    public function test_unir_productos_duplicados(): void
    {
        $arroz = $this->crear('Arroz largo fino', ['codigo_barras' => self::GALLO, 'marca' => 'Gallo', 'stock_inicial' => '5']);
        $duplicado = $this->crear('Arroz Molinos', ['codigo_barras' => self::MOLINOS, 'marca' => 'Molinos Ala',
            'stock_inicial' => '3', 'fecha_vencimiento' => now()->addMonth()->toDateString()]);
        $lentejas = $this->crear('Lentejas');

        $recetas = app(ServicioRecetas::class);
        $conLosDos = $recetas->crear($this->comedor, $this->ana, ['nombre' => 'Arroz doble', 'porciones_base' => 10, 'ingredientes' => [
            ['producto_id' => $arroz, 'cantidad' => '1'], ['producto_id' => $duplicado, 'cantidad' => '0.5'],
        ]]);
        $soloDuplicado = $recetas->crear($this->comedor, $this->ana, ['nombre' => 'Arroz con lentejas', 'porciones_base' => 10, 'ingredientes' => [
            ['producto_id' => $duplicado, 'cantidad' => '2'], ['producto_id' => $lentejas, 'cantidad' => '1'],
        ]]);

        // Solo el administrador une productos.
        $this->actingAs($this->carlos, 'sanctum')
            ->postJson($this->url("/productos/{$duplicado}/union"), ['destino_id' => $arroz])->assertForbidden();

        $this->actingAs($this->ana, 'sanctum')
            ->postJson($this->url("/productos/{$duplicado}/union"), ['destino_id' => $arroz])->assertOk()
            ->assertJsonPath('id', $arroz)
            ->assertJsonPath('stock_actual', '8.000')
            ->assertJsonPath('fecha_vencimiento', now()->addMonth()->toDateString())
            ->assertJsonPath('marcas', 'Gallo, Molinos Ala');

        $viejo = Producto::find($duplicado);
        $this->assertFalse($viejo->activo);
        $this->assertSame('0.000', $viejo->stock_actual);
        // Los dos historiales cuentan la unión.
        $this->assertSame('Unido con Arroz largo fino', $viejo->movimientos()->latest('id')->value('observacion'));

        // Recetas: se suman las cantidades donde estaban los dos; si no, cambia el producto.
        $this->assertSame([$arroz => '1.500'], RecetaIngrediente::where('receta_id', $conLosDos->id)->pluck('cantidad', 'producto_id')->all());
        $this->assertSame('2.000', RecetaIngrediente::where('receta_id', $soloDuplicado->id)->where('producto_id', $arroz)->value('cantidad'));

        // Escanear el código del duplicado abre el producto que quedó.
        $this->getJson($this->url('/escaneos/'.self::MOLINOS))->assertJsonPath('producto.id', $arroz);
    }

    public function test_no_se_unen_productos_con_distinta_unidad(): void
    {
        $arroz = $this->crear('Arroz largo fino');
        $leche = $this->crear('Leche', ['unidad_medida_id' => UnidadMedida::where('codigo', 'l')->value('id')]);

        $this->actingAs($this->ana, 'sanctum')
            ->postJson($this->url("/productos/{$leche}/union"), ['destino_id' => $arroz])
            ->assertStatus(422)->assertJsonPath('codigo', 'unidades_distintas');
        $this->postJson($this->url("/productos/{$arroz}/union"), ['destino_id' => $arroz])
            ->assertStatus(422)->assertJsonPath('codigo', 'mismo_producto');
    }
}
