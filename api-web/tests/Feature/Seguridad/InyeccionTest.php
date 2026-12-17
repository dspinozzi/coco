<?php

namespace Tests\Feature\Seguridad;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Inyección de código (SEG-09, SEG-10) y separación stock/gastos (S-21).
 * Casos de prueba: CP-SEG-03, CP-SEG-04 y CP-STK-06.
 *
 * Por qué no hace falta "limpiar" los textos: Eloquent y el Query Builder
 * mandan los valores aparte de la consulta (parámetros preparados), así que
 * un ' OR 1=1 -- es solo texto. Y Blade escapa todo lo que se muestra con
 * {{ }}, así que un <script> se ve como texto y no se ejecuta.
 */
class InyeccionTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $carlos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->comedor = $this->crearComedor();
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock, CodigoRol::Gastos]);
    }

    private function crearProducto(string $nombre, ?Comedor $comedor = null, ?Usuario $quien = null): int
    {
        $comedor ??= $this->comedor;

        return $this->actingAs($quien ?? $this->carlos, 'sanctum')
            ->postJson("/api/v1/comedores/{$comedor->id}/productos", [
                'nombre' => $nombre,
                'categoria_id' => CategoriaProducto::value('id'),
                'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'),
                'stock_minimo' => '0',
            ])->assertCreated()->json('id');
    }

    /** CP-SEG-03: textos con SQL se tratan como texto. */
    public function test_inyeccion_sql(): void
    {
        $this->crearProducto('Arroz');
        // Producto de OTRO comedor: no tiene que aparecer nunca.
        $ajeno = $this->crearComedor();
        $this->crearProducto('Secreto ajeno', $ajeno, $ajeno->propietario);
        $this->actingAs($this->carlos, 'sanctum');

        // Paso 1: buscar con texto malicioso → sin error y sin datos ajenos.
        $this->getJson("/api/v1/comedores/{$this->comedor->id}/productos?buscar=".urlencode("' OR 1=1 --"))
            ->assertOk()->assertJsonCount(0, 'data');
        $this->get("/comedores/{$this->comedor->id}/stock?buscar=".urlencode("' OR 1=1 --"))
            ->assertOk()->assertDontSee('Secreto ajeno');

        // Paso 2: nombre con un DROP TABLE → se guarda literal, la tabla sigue.
        $id = $this->crearProducto("Arroz'); DROP TABLE productos; --");
        $this->assertTrue(Schema::hasTable('productos'));
        $this->assertSame("Arroz'); DROP TABLE productos; --", Producto::find($id)->nombre);
        $this->assertSame(3, Producto::count());
    }

    /** CP-SEG-04 (parte automática): HTML y scripts se muestran como texto en la web. */
    public function test_xss_se_muestra_como_texto(): void
    {
        $this->crearProducto('<b>Fideos</b>');
        $this->actingAs($this->carlos, 'sanctum')
            ->postJson("/api/v1/comedores/{$this->comedor->id}/postits", ['texto' => "<script>alert('x')</script>"])
            ->assertCreated();

        $this->actingAs($this->carlos)->get("/comedores/{$this->comedor->id}/stock")
            ->assertOk()
            ->assertSee('&lt;b&gt;Fideos&lt;/b&gt;', false)
            ->assertDontSee('<b>Fideos</b>', false);
        $this->get("/comedores/{$this->comedor->id}/postits")
            ->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('x')</script>", false);

        // La API devuelve el texto tal cual (JSON no ejecuta nada); la app lo
        // muestra en un TextView, que tampoco interpreta HTML.
        $this->getJson("/api/v1/comedores/{$this->comedor->id}/postits")
            ->assertJsonPath('data.0.texto', "<script>alert('x')</script>");
    }

    /** CP-STK-06: la mercadería donada entra al stock y no toca los gastos (S-21). */
    public function test_donacion_de_mercaderia_no_aparece_en_gastos(): void
    {
        $fideos = $this->crearProducto('Fideos tirabuzón');
        $resumenAntes = $this->getJson("/api/v1/comedores/{$this->comedor->id}/gastos/resumen")->assertOk()->json();

        $this->postJson("/api/v1/comedores/{$this->comedor->id}/productos/{$fideos}/movimientos", [
            'tipo' => 'donacion', 'cantidad' => '15', 'observacion' => 'Donación de la parroquia',
        ])->assertCreated();

        $this->assertDatabaseHas('movimientos_stock', ['producto_id' => $fideos, 'tipo' => 'donacion']);
        $this->getJson("/api/v1/comedores/{$this->comedor->id}/gastos/resumen")->assertOk()
            ->assertJsonPath('total_gastado', $resumenAntes['total_gastado'])
            ->assertJsonPath('total_donado', $resumenAntes['total_donado']);
        $this->getJson("/api/v1/comedores/{$this->comedor->id}/gastos")->assertOk()->assertJsonCount(0, 'data');
    }
}
