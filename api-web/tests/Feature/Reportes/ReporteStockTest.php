<?php

namespace Tests\Feature\Reportes;

use App\Enums\CodigoRol;
use App\Enums\TipoMovimiento;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioRecetas;
use App\Servicios\ServicioStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use OpenSpout\Reader\XLSX\Reader;
use Tests\TestCase;

/**
 * CU-30 Reporte de stock (CP-REP-01) y exportación a Excel (I-3, CP-REP-02).
 * Hoy es el martes 16/03/2027; el período por defecto es del 01/03 al 16/03.
 */
class ReporteStockTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $ana;     // ADMIN

    private Usuario $carlos;  // STOCK

    private Usuario $lucia;   // COCINA

    private Producto $arroz;

    private Producto $cebolla;

    protected function setUp(): void
    {
        parent::setUp();
        $this->comedor = $this->crearComedor(null, ['nombre' => 'Los Pibes']);
        $this->ana = $this->comedor->propietario;
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock]);
        $this->lucia = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
        $stock = app(ServicioStock::class);
        $almacen = CategoriaProducto::where('nombre', 'Almacén')->value('id') ?? CategoriaProducto::value('id');

        // Febrero: compra de arroz que NO entra en el período de marzo.
        $this->travelTo(Carbon::parse('2027-02-10 10:00'));
        $this->arroz = $stock->crearProducto($this->comedor, $this->carlos, ['nombre' => 'Arroz', 'categoria_id' => $almacen,
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_minimo' => '5', 'stock_inicial' => '2']);
        $this->cebolla = $stock->crearProducto($this->comedor, $this->carlos, ['nombre' => 'Cebolla', 'categoria_id' => $almacen,
            'unidad_medida_id' => UnidadMedida::where('codigo', 'u')->value('id'), 'stock_minimo' => '10', 'stock_inicial' => '20']);
        $stock->registrarMovimiento($this->arroz, $this->carlos, TipoMovimiento::Compra, ['cantidad' => '1']);

        // Marzo: donación, merma y ajuste de cebolla; compra de arroz.
        $this->travelTo(Carbon::parse('2027-03-05 10:00'));
        $stock->registrarMovimiento($this->cebolla, $this->carlos, TipoMovimiento::Donacion, ['cantidad' => '5', 'fecha_vencimiento' => '2027-03-20']);
        $stock->registrarMovimiento($this->cebolla, $this->carlos, TipoMovimiento::Merma, ['cantidad' => '3', 'observacion' => 'Podridas']);
        $stock->registrarMovimiento($this->cebolla, $this->carlos, TipoMovimiento::Ajuste, ['cantidad_contada' => '8', 'observacion' => 'Conteo']);
        $stock->registrarMovimiento($this->arroz, $this->carlos, TipoMovimiento::Compra, ['cantidad' => '1.5']);

        // 16/03: se cocinan 6 kg de arroz con 4,5 en stock → 1,5 kg sin stock.
        $this->travelTo(Carbon::parse('2027-03-16 12:00'));
        $this->cocinarArroz('6');
    }

    private function cocinarArroz(string $kilos): void
    {
        $receta = app(ServicioRecetas::class)->crear($this->comedor, $this->ana, ['nombre' => 'Arroz', 'porciones_base' => 50,
            'ingredientes' => [['producto_id' => $this->arroz->id, 'cantidad' => $kilos]]]);
        $base = "/comedores/{$this->comedor->id}";
        $this->actingAs($this->ana)->post("{$base}/hoy/cocinar", ['receta_id' => $receta->id,
            'turno_id' => $this->comedor->turnos()->value('id'), 'porciones' => 50]);
        $menu = MenuProgramado::firstOrFail();
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['clave_idempotencia' => (string) Str::uuid(), 'porciones_reales' => 50,
            'reales' => [$this->arroz->id => str_replace('.', ',', $kilos)], 'teoricas_previas' => [$this->arroz->id => $kilos],
            'confirmar_sin_stock' => '1', 'accion' => 'confirmar'])->assertSessionHas('estado');
    }

    private function url(string $consulta = ''): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/reportes/stock{$consulta}";
    }

    /** CU-30 pasos 1 a 3: cualquier miembro ve el reporte del período. */
    public function test_reporte_en_pantalla(): void
    {
        $this->actingAs($this->lucia, 'sanctum');
        $respuesta = $this->getJson($this->url())->assertOk()
            ->assertJsonPath('desde', '2027-03-01')->assertJsonPath('hasta', '2027-03-16')
            ->assertJsonCount(2, 'data');

        $arroz = $respuesta->json('data.0');
        $this->assertSame(['Arroz', 'kg', '0.000', '5.000', 'sin_stock'], [$arroz['producto'], $arroz['unidad'], $arroz['stock_actual'], $arroz['stock_minimo'], $arroz['estado']]);
        // Sin stock no hay vencimiento (RN-19).
        $this->assertNull($arroz['vencimiento']);
        // La compra de febrero queda afuera; los 6 kg cocinados cuentan como consumo (4,5 con stock + 1,5 sin stock).
        $this->assertSame('1.500', $arroz['ingresos_compra']);
        $this->assertSame('4.500', $arroz['consumos']);
        $this->assertSame('1.500', $arroz['diferencias_sin_stock']);

        $cebolla = $respuesta->json('data.1');
        $this->assertSame('8.000', $cebolla['stock_actual']);
        $this->assertSame('bajo', $cebolla['estado']);
        $this->assertSame('2027-03-20', $cebolla['vencimiento']);
        $this->assertSame('5.000', $cebolla['ingresos_donacion']);
        // Merma −3 y ajuste de 22 a 8 (−14): −17.
        $this->assertSame('-17.000', $cebolla['ajustes_y_mermas']);

        // Con el período de febrero, la compra de febrero sí aparece.
        $this->getJson($this->url('?desde=2027-02-01&hasta=2027-02-28'))->assertJsonPath('data.0.ingresos_compra', '1.000');
    }

    public function test_filtros(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $this->getJson($this->url('?filtro=por_vencer'))->assertJsonCount(1, 'data')->assertJsonPath('data.0.producto', 'Cebolla');
        $this->getJson($this->url('?filtro=stock_bajo'))->assertJsonCount(2, 'data');
        $this->getJson($this->url('?categoria=999999'))->assertJsonCount(0, 'data');
        $this->getJson($this->url('?desde=2027-03-10&hasta=2027-03-01'))->assertStatus(422);
        $this->getJson($this->url('?formato=pdf'))->assertStatus(422);
    }

    /** CP-REP-01: CSV con BOM, ";", coma decimal y CRLF; COCINA no puede exportar. */
    public function test_exportar_csv(): void
    {
        $this->actingAs($this->carlos, 'sanctum');
        $respuesta = $this->get($this->url('?formato=csv'))->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('coco-stock-los-pibes-2027-03-16.csv', $respuesta->headers->get('Content-Disposition'));
        $csv = $respuesta->getContent();
        $this->assertStringStartsWith("\u{FEFF}Producto;Categoría;Unidad;Stock actual;", $csv);
        $this->assertStringContainsString(";kg;0,000;5,000;Sin stock;;1,500;0,000;4,500;0,000;1,500\r\n", $csv);
        // Unidades enteras sin decimales.
        $this->assertStringContainsString(";u;8;10;Bajo;20/03/2027;0;5;0;-17;0\r\n", $csv);

        $this->actingAs($this->lucia, 'sanctum');
        $this->get($this->url('?formato=csv'))->assertForbidden();
        $this->get($this->url('?formato=xlsx'))->assertForbidden();
    }

    /** I-3: el XLSX tiene una hoja, encabezados y números de verdad. */
    public function test_exportar_xlsx(): void
    {
        $this->actingAs($this->ana, 'sanctum');
        $respuesta = $this->get($this->url('?formato=xlsx'))->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        $this->assertStringContainsString('coco-stock-los-pibes-2027-03-16.xlsx', $respuesta->headers->get('Content-Disposition'));

        $filas = $this->leerXlsx($respuesta->getFile()->getPathname());
        $this->assertSame('Producto', $filas[0][0]);
        $this->assertSame('Arroz', $filas[1][0]);
        $this->assertEquals(1.5, $filas[1][7]);   // Ingresos por compra, como número
        $this->assertEquals(-17, $filas[2][10]);  // Ajustes y mermas de la cebolla
    }

    /** CP-REP-02: los gastos del mes también salen en Excel. */
    public function test_gastos_en_xlsx(): void
    {
        $jorge = $this->sumarAlComedor($this->comedor, [CodigoRol::Gastos]);
        $this->actingAs($jorge, 'sanctum');
        $alimentos = $this->comedor->categoriasGasto()->where('nombre', 'Alimentos')->value('id');
        $this->postJson("/api/v1/comedores/{$this->comedor->id}/gastos", ['tipo' => 'gasto', 'categoria_id' => $alimentos,
            'fecha' => '2027-03-16', 'monto' => '18500.50'])->assertCreated();

        $respuesta = $this->get("/api/v1/comedores/{$this->comedor->id}/reportes/gastos?anio=2027&mes=3&formato=xlsx")->assertOk();
        $filas = $this->leerXlsx($respuesta->getFile()->getPathname());
        $this->assertSame(['Fecha', 'Tipo', 'Categoría'], array_slice($filas[0], 0, 3));
        $this->assertEquals(18500.5, $filas[1][5]);
    }

    /** W-13 en la web: tabla y botones de descarga solo para quien puede exportar. */
    public function test_reporte_en_la_web(): void
    {
        $base = "/comedores/{$this->comedor->id}/stock";
        $this->actingAs($this->carlos);
        $this->get($base)->assertOk()->assertSee('Reporte');
        $this->get("{$base}/reporte")->assertOk()->assertSee('Reporte de stock')->assertSee('Descargar Excel')
            ->assertSee('del 01/03/2027 al 16/03/2027');
        $this->get("{$base}/reporte?formato=xlsx")->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($this->lucia);
        $this->get("{$base}/reporte")->assertOk()->assertDontSee('Descargar Excel');
        $this->get("{$base}/reporte?formato=csv")->assertForbidden();
    }

    /** @return list<list<mixed>> las filas de la primera hoja */
    private function leerXlsx(string $ruta): array
    {
        $lector = new Reader;
        $lector->open($ruta);
        $filas = [];
        foreach ($lector->getSheetIterator() as $hoja) {
            foreach ($hoja->getRowIterator() as $fila) {
                $filas[] = $fila->toArray();
            }
            break;
        }
        $lector->close();

        return $filas;
    }
}
