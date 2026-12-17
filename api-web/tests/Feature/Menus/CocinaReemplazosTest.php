<?php

namespace Tests\Feature\Menus;

use App\Enums\CodigoRol;
use App\Enums\EstadoMenu;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Models\MovimientoStock;
use App\Models\Notificacion;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioProgramacion;
use App\Servicios\ServicioRecetas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Cambios al cocinar (RN-20, actualizada el 17/12): "Usé otro" reemplaza un
 * ingrediente solo por ese día, se pueden agregar productos que la receta no
 * tenía y, si se quiere, lo cocinado queda como receta nueva.
 * Caso de prueba: CP-COC-09 (pasos 4 y 5).
 *
 * Escenario: la receta "Arroz con pollo" (50 porciones: Arroz 4 kg, Pollo
 * 6 kg) y hoy no hay pollo, pero hay carne.
 */
class CocinaReemplazosTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $carlos;

    private Usuario $marta;

    private Receta $receta;

    private MenuProgramado $menu;

    /** @var array<string, int> */
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-16 09:00'));

        $this->comedor = $this->crearComedor();
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Menu]);
        $this->marta = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);

        foreach (['Arroz' => '20', 'Pollo' => '1', 'Carne' => '10', 'Cebolla' => '5', 'Morrón' => '0'] as $nombre => $stock) {
            $this->p[$nombre] = Producto::forceCreate([
                'comedor_id' => $this->comedor->id, 'nombre' => $nombre, 'categoria_id' => CategoriaProducto::value('id'),
                'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_actual' => $stock,
            ])->id;
        }

        $this->receta = app(ServicioRecetas::class)->crear($this->comedor, $this->carlos, [
            'nombre' => 'Arroz con pollo', 'porciones_base' => 50, 'ingredientes' => [
                ['producto_id' => $this->p['Arroz'], 'cantidad' => '4'],
                ['producto_id' => $this->p['Pollo'], 'cantidad' => '6'],
            ]]);
        app(ServicioProgramacion::class)->programar($this->comedor, $this->carlos, [
            'receta_id' => $this->receta->id, 'turno_id' => $this->comedor->turnos()->where('nombre', 'Almuerzo')->value('id'),
            'porciones_estimadas' => 50, 'fecha_desde' => '2027-03-16', 'fecha_hasta' => '2027-03-16',
            'dias_semana' => ServicioProgramacion::DIAS,
        ]);
        $this->menu = MenuProgramado::firstOrFail();
        $this->actingAs($this->marta, 'sanctum');
    }

    private function url(): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/menus/{$this->menu->id}/confirmacion";
    }

    /** Arroz como dice la receta, Pollo en 0 y lo que se pase de más. */
    private function pedido(array $extras = [], array $datos = []): array
    {
        return $datos + [
            'clave_idempotencia' => (string) Str::uuid(),
            'porciones_reales' => 50,
            'lineas' => array_merge([
                ['producto_id' => $this->p['Arroz'], 'cantidad_real' => '4'],
                ['producto_id' => $this->p['Pollo'], 'cantidad_real' => '0'],
            ], $extras),
        ];
    }

    private function stock(string $nombre): string
    {
        return Producto::find($this->p[$nombre])->stock_actual;
    }

    /** "Usé otro": baja el stock de la carne, la receta no cambia y el planificador se entera. */
    public function test_usar_otro_producto_en_lugar_de_un_ingrediente(): void
    {
        $this->postJson($this->url(), $this->pedido([
            ['producto_id' => $this->p['Carne'], 'cantidad_real' => '5', 'reemplaza_producto_id' => $this->p['Pollo']],
        ]))->assertCreated()
            ->assertJsonPath('lineas.1.producto', 'Pollo')
            ->assertJsonPath('lineas.1.cantidad_real', '0.000')
            ->assertJsonPath('lineas.2.producto', 'Carne')
            ->assertJsonPath('lineas.2.cantidad_teorica', null)
            ->assertJsonPath('lineas.2.reemplaza', 'Pollo')
            ->assertJsonPath('lineas.2.agregado', false)
            ->assertJsonPath('receta_nueva', null);

        $this->assertSame(['16.000', '1.000', '5.000'], [$this->stock('Arroz'), $this->stock('Pollo'), $this->stock('Carne')]);
        $this->assertSame('Arroz con pollo · Almuerzo del 16/03 (en lugar de Pollo)',
            MovimientoStock::where('producto_id', $this->p['Carne'])->value('observacion'));

        // La receta queda igual: Arroz y Pollo.
        $this->assertSame([$this->p['Arroz'], $this->p['Pollo']],
            $this->receta->ingredientes()->orderBy('producto_id')->pluck('producto_id')->all());
        $this->assertSame(EstadoMenu::Confirmado, $this->menu->refresh()->estado);

        // Aviso al planificador (no a quien cocinó).
        $aviso = Notificacion::where('titulo', 'like', 'Cambio de ingredientes%')->firstOrFail();
        $this->assertStringContainsString('con Carne en lugar de Pollo', $aviso->mensaje);
        $destinatarios = DB::table('notificacion_destinatarios')->where('notificacion_id', $aviso->id)->pluck('usuario_id');
        $this->assertContains($this->carlos->id, $destinatarios);
        $this->assertNotContains($this->marta->id, $destinatarios);
    }

    /** Agregar un producto que la receta no tenía, y un reemplazo parcial (queda algo de pollo). */
    public function test_agregar_producto_y_reemplazo_parcial(): void
    {
        $pedido = $this->pedido([
            ['producto_id' => $this->p['Carne'], 'cantidad_real' => '4', 'reemplaza_producto_id' => $this->p['Pollo']],
            ['producto_id' => $this->p['Cebolla'], 'cantidad_real' => '1,5'],
        ]);
        $pedido['lineas'][1]['cantidad_real'] = '1';

        $this->postJson($this->url(), $pedido)->assertCreated()
            ->assertJsonPath('lineas.3.producto', 'Cebolla')
            ->assertJsonPath('lineas.3.agregado', true)
            ->assertJsonPath('lineas.3.reemplaza', null);

        $this->assertSame(['0.000', '6.000', '3.500'], [$this->stock('Pollo'), $this->stock('Carne'), $this->stock('Cebolla')]);
        $this->assertSame('Arroz con pollo · Almuerzo del 16/03 (agregado)',
            MovimientoStock::where('producto_id', $this->p['Cebolla'])->value('observacion'));
        $this->assertStringContainsString('con Carne en lugar de Pollo y agregó Cebolla',
            Notificacion::where('titulo', 'like', 'Cambio de ingredientes%')->value('mensaje'));
    }

    /** Sin reemplazos ni agregados no hay aviso de cambio de ingredientes. */
    public function test_sin_cambios_no_hay_aviso(): void
    {
        $this->postJson($this->url(), $this->pedido([], ['confirmar_sin_stock' => true]))->assertCreated();
        $this->assertSame(0, Notificacion::where('titulo', 'like', 'Cambio de ingredientes%')->count());
    }

    /** Lo que no se puede: nada queda grabado. */
    public function test_reemplazos_y_agregados_invalidos(): void
    {
        $otro = $this->crearComedor();
        $ajeno = Producto::forceCreate([
            'comedor_id' => $otro->id, 'nombre' => 'Fideos', 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_actual' => '9',
        ]);
        Producto::whereKey($this->p['Cebolla'])->update(['activo' => false]);

        $casos = [
            // Un producto de otro comedor o dado de baja.
            'producto_invalido' => [['producto_id' => $ajeno->id, 'cantidad_real' => '1']],
            'producto_invalido ' => [['producto_id' => $this->p['Cebolla'], 'cantidad_real' => '1']],
            // Reemplaza a algo que no está en la receta.
            'reemplazo_invalido' => [['producto_id' => $this->p['Carne'], 'cantidad_real' => '1', 'reemplaza_producto_id' => $this->p['Morrón']]],
            // Un agregado sin cantidad.
            'cantidad_invalida' => [['producto_id' => $this->p['Carne'], 'cantidad_real' => '0']],
            // El mismo producto dos veces (lo frena la validación del pedido).
            'datos_invalidos' => [
                ['producto_id' => $this->p['Carne'], 'cantidad_real' => '1'],
                ['producto_id' => $this->p['Carne'], 'cantidad_real' => '2'],
            ],
        ];
        foreach ($casos as $codigo => $extras) {
            $this->postJson($this->url(), $this->pedido($extras))
                ->assertStatus(422)->assertJsonPath('codigo', trim($codigo));
        }

        // Un ingrediente de la receta no puede "reemplazar" a otro.
        $pedido = $this->pedido();
        $pedido['lineas'][0]['reemplaza_producto_id'] = $this->p['Pollo'];
        $this->postJson($this->url(), $pedido)->assertStatus(422)->assertJsonPath('codigo', 'reemplazo_invalido');

        $this->assertSame(EstadoMenu::Programado, $this->menu->refresh()->estado);
        $this->assertSame(0, MovimientoStock::count());
    }

    /** Un agregado sin stock suficiente también pide "Confirmar igual". */
    public function test_agregado_sin_stock(): void
    {
        $extras = [['producto_id' => $this->p['Morrón'], 'cantidad_real' => '1']];
        $this->postJson($this->url(), $this->pedido($extras))
            ->assertStatus(409)->assertJsonPath('codigo', 'stock_insuficiente');

        $this->postJson($this->url(), $this->pedido($extras, ['confirmar_sin_stock' => true]))->assertCreated()
            ->assertJsonPath('lineas.2.cantidad_sin_stock', '1.000');
    }

    /** "Guardar como receta nueva": con lo que se usó de verdad y las porciones cocinadas. */
    public function test_guardar_como_receta_nueva(): void
    {
        // Para 40 porciones la receta pide 3,2 kg de arroz.
        $pedido = $this->pedido([
            ['producto_id' => $this->p['Carne'], 'cantidad_real' => '5', 'reemplaza_producto_id' => $this->p['Pollo']],
            ['producto_id' => $this->p['Cebolla'], 'cantidad_real' => '1'],
        ], ['porciones_reales' => 40, 'guardar_como_receta' => '  Arroz con carne ']);
        $pedido['lineas'][0]['cantidad_real'] = '3.2';

        $id = $this->postJson($this->url(), $pedido)->assertCreated()
            ->assertJsonPath('receta_nueva.nombre', 'Arroz con carne')
            ->json('receta_nueva.id');

        $nueva = Receta::with('ingredientes')->findOrFail($id);
        $this->assertSame(40, $nueva->porciones_base);
        $this->assertSame('Variante de Arroz con pollo, cocinada el 16/03/2027.', $nueva->descripcion);
        // Sin el pollo (quedó en 0), con lo que se usó de verdad.
        $this->assertEqualsCanonicalizing(
            [$this->p['Arroz'] => '3.200', $this->p['Carne'] => '5.000', $this->p['Cebolla'] => '1.000'],
            $nueva->ingredientes->pluck('cantidad', 'producto_id')->all());
        $this->assertSame('Arroz con pollo', $this->receta->refresh()->nombre);
    }

    /** Si el nombre de la receta nueva ya existe, no se confirma nada (todo o nada). */
    public function test_receta_nueva_con_nombre_repetido(): void
    {
        $this->postJson($this->url(), $this->pedido([
            ['producto_id' => $this->p['Carne'], 'cantidad_real' => '5', 'reemplaza_producto_id' => $this->p['Pollo']],
        ], ['guardar_como_receta' => 'arroz con pollo']))->assertStatus(422);

        $this->assertSame(EstadoMenu::Programado, $this->menu->refresh()->estado);
        $this->assertSame('10.000', $this->stock('Carne'));
        $this->assertSame(1, Receta::count());
    }
}
