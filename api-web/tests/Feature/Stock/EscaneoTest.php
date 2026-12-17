<?php

namespace Tests\Feature\Stock;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\ConsultaOpenFoodFacts;
use App\Models\UnidadMedida;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Escanear un código de barras (CU-19) con Open Food Facts simulado.
 * Casos de prueba: CP-STK-03 (parte automática) y CP-STK-04.
 */
class EscaneoTest extends TestCase
{
    private const CODIGO = '7790580123456';

    protected function setUp(): void
    {
        parent::setUp();
        RateLimiter::clear('open-food-facts');
    }

    /** Respuesta de Open Food Facts para un producto que existe (formato de 07-interfaces.md §2.2). */
    private function simularEncontrado(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::response([
            'code' => self::CODIGO,
            'status' => 1,
            'product' => [
                'product_name' => 'Rice',
                'product_name_es' => 'Arroz largo fino',
                'brands' => 'Marca Uno, Grupo Uno',
                'categories_tags' => ['en:plant-based-foods', 'en:cereals-and-their-products', 'en:rices'],
                'quantity' => '1 kg',
            ],
        ])]);
    }

    private function escanear($comedor, string $codigo = self::CODIGO)
    {
        return $this->getJson("/api/v1/comedores/{$comedor->id}/escaneos/{$codigo}");
    }

    /** CP-STK-03: sugerencia de Open Food Facts, guardada para el siguiente comedor. */
    public function test_producto_nuevo_con_sugerencia_y_cache(): void
    {
        $this->simularEncontrado();
        $comedor = $this->crearComedor();

        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor)->assertOk()->assertExactJson([
            'codigo_barras' => self::CODIGO,
            'encontrado_en' => 'open_food_facts',
            'producto' => null,
            'marca' => null,
            'parecidos' => [],
            'sugerencia' => [
                'nombre' => 'Arroz largo fino',
                'marca' => 'Marca Uno',
                'categoria_id_sugerida' => CategoriaProducto::where('nombre', 'Almacén')->value('id'),
                'unidad_medida_id_sugerida' => null,
                'cantidad_envase' => '1 kg',
                'fuente' => 'Open Food Facts (ODbL)',
                'origen' => 'open_food_facts',
            ],
        ]);

        // El pedido se identificó como pide Open Food Facts.
        Http::assertSent(fn (Request $pedido) => str_starts_with($pedido->header('User-Agent')[0], 'CoCo/1.0 (')
            && str_contains($pedido->url(), '/api/v2/product/'.self::CODIGO));

        // Otro comedor escanea el mismo código: se usa la copia guardada.
        $otro = $this->crearComedor();
        $this->actingAs($otro->propietario, 'sanctum');
        $this->escanear($otro)->assertOk()->assertJsonPath('sugerencia.nombre', 'Arroz largo fino');
        Http::assertSentCount(1);
    }

    /** Catálogo compartido: lo que cargó otro comedor se sugiere antes que Open Food Facts. */
    public function test_catalogo_compartido_entre_comedores(): void
    {
        Http::fake(); // si se llamara a Open Food Facts, lo veríamos abajo
        $almacen = CategoriaProducto::where('nombre', 'Almacén')->value('id');
        $unidad = UnidadMedida::where('codigo', 'paq')->value('id');

        // Dos comedores cargaron la harina igual; un tercero se equivocó en el nombre.
        foreach (['Harina leudante', 'Harina leudante', 'Harina leudant'] as $nombre) {
            $otro = $this->crearComedor();
            $this->actingAs($otro->propietario, 'sanctum')->postJson("/api/v1/comedores/{$otro->id}/productos", [
                'nombre' => $nombre, 'marca' => 'Blancaflor', 'categoria_id' => $almacen,
                'unidad_medida_id' => $unidad, 'codigo_barras' => self::CODIGO, 'stock_minimo' => '5',
                'stock_inicial' => '40',
            ])->assertCreated();
        }

        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor)->assertOk()->assertExactJson([
            'codigo_barras' => self::CODIGO,
            'encontrado_en' => 'catalogo_coco',
            'producto' => null,
            'marca' => null,
            'parecidos' => [],
            'sugerencia' => [
                'nombre' => 'Harina leudante', // la versión más repetida
                'marca' => 'Blancaflor',
                'categoria_id_sugerida' => $almacen,
                'unidad_medida_id_sugerida' => $unidad,
                'cantidad_envase' => null,
                'fuente' => 'Catálogo de CoCo (otros comedores)',
                'origen' => 'catalogo_coco',
            ],
        ]);
        Http::assertNothingSent();

        // El alta registra de dónde salieron los datos.
        $this->postJson("/api/v1/comedores/{$comedor->id}/productos", [
            'nombre' => 'Harina leudante', 'marca' => 'Blancaflor', 'categoria_id' => $almacen,
            'unidad_medida_id' => $unidad, 'codigo_barras' => self::CODIGO, 'stock_minimo' => '5',
            'origen' => 'catalogo_coco',
        ])->assertCreated();
        $this->assertSame('catalogo_coco', $comedor->productos()->first()->origen);
    }

    /** CU-19 FA1: si el comedor ya lo tiene, se devuelve su producto (sin consultar afuera). */
    public function test_producto_que_ya_esta_en_el_comedor(): void
    {
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario, 'sanctum');
        $this->postJson("/api/v1/comedores/{$comedor->id}/productos", [
            'nombre' => 'Puré de tomate',
            'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'u')->value('id'),
            'stock_minimo' => '12',
            'stock_inicial' => '18',
            'codigo_barras' => '7790070012345',
            'marca' => 'Arcor',
        ])->assertCreated();

        $this->escanear($comedor, '7790070012345')->assertOk()
            ->assertJsonPath('encontrado_en', 'comedor')
            ->assertJsonPath('marca', 'Arcor')
            ->assertJsonPath('producto.nombre', 'Puré de tomate')
            ->assertJsonPath('producto.stock_actual', '18.000')
            ->assertJsonPath('sugerencia', null);

        Http::assertNothingSent();
    }

    /** CP-STK-04 paso 2: Open Food Facts no conoce el código; se guarda "no encontrado". */
    public function test_codigo_desconocido(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::response(['status' => 0, 'status_verbose' => 'product not found'], 404)]);
        $comedor = $this->crearComedor();

        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor)->assertOk()
            ->assertJsonPath('encontrado_en', 'ninguno')
            ->assertJsonPath('sugerencia', null);

        $this->assertFalse(ConsultaOpenFoodFacts::find(self::CODIGO)->encontrado);
    }

    /** CP-STK-04 paso 1: Open Food Facts no responde; nunca bloquea y no se guarda. */
    public function test_open_food_facts_no_responde(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => fn () => throw new ConnectionException('Tiempo de espera agotado')]);
        $comedor = $this->crearComedor();

        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor)->assertOk()->assertJsonPath('encontrado_en', 'ninguno');
        $this->assertNull(ConsultaOpenFoodFacts::find(self::CODIGO)); // se reintenta la próxima vez
    }

    public function test_error_del_servidor_externo_tampoco_bloquea(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => Http::response('Servicio no disponible', 503)]);
        $comedor = $this->crearComedor();

        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor)->assertOk()->assertJsonPath('encontrado_en', 'ninguno');
    }

    /** Un error inesperado (por ejemplo, falta la tabla de caché) tampoco rompe el escaneo. */
    public function test_error_inesperado_tampoco_bloquea(): void
    {
        Http::fake(['world.openfoodfacts.org/*' => fn () => throw new \RuntimeException('cURL error 60: SSL certificate problem')]);
        $comedor = $this->crearComedor();

        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor)->assertOk()->assertJsonPath('encontrado_en', 'ninguno');

        Schema::drop('consultas_open_food_facts');
        $this->escanear($comedor)->assertOk()->assertJsonPath('encontrado_en', 'ninguno');
    }

    /** Límite propio: más de 10 consultas por minuto no salen hacia Open Food Facts. */
    public function test_limite_de_consultas_por_minuto(): void
    {
        $this->simularEncontrado();
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario, 'sanctum');

        for ($i = 0; $i < 11; $i++) {
            $this->escanear($comedor, '77900000000'.str_pad((string) $i, 2, '0', STR_PAD_LEFT));
        }

        Http::assertSentCount(10);
    }

    /** La caché vence a los 30 días. */
    public function test_la_copia_guardada_vence(): void
    {
        $this->simularEncontrado();
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario, 'sanctum');

        $this->escanear($comedor);
        $this->travel(31)->days();
        $this->escanear($comedor);

        Http::assertSentCount(2);
    }

    public function test_codigo_invalido_y_permisos(): void
    {
        $comedor = $this->crearComedor();
        $lectura = $this->sumarAlComedor($comedor, [CodigoRol::Lectura]);

        $this->actingAs($comedor->propietario, 'sanctum');
        $this->escanear($comedor, 'ABC123')->assertNotFound();
        $this->escanear($comedor, '1234')->assertNotFound();

        // Quien solo puede ver el stock no dispara consultas externas.
        $this->actingAs($lectura, 'sanctum');
        $this->escanear($comedor)->assertOk()->assertJsonPath('encontrado_en', 'ninguno');
        Http::assertNothingSent();

        $otro = $this->crearComedor();
        $this->escanear($otro)->assertNotFound();
    }
}
