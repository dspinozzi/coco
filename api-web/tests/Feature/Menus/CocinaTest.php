<?php

namespace Tests\Feature\Menus;

use App\Enums\CodigoRol;
use App\Enums\EstadoMenu;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\ConsumoDetalle;
use App\Models\MenuProgramado;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioProgramacion;
use App\Servicios\ServicioRecetas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use RuntimeException;
use Tests\TestCase;

/**
 * La cocina: menú del día y confirmación (CU-03, CU-04, RN-04, RN-06, RN-07,
 * RN-18, RN-20). Casos de prueba CP-COC-01 a CP-COC-07 y CP-COC-09, con los
 * datos de 09-casos-de-prueba.md: hoy es el martes 16/03/2027.
 */
class CocinaTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $marta;

    private Receta $guiso;

    private Receta $arroz;

    private MenuProgramado $menu;

    /** @var array<string, int> */
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-16 09:00'));

        $this->comedor = $this->crearComedor();
        $carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Menu]);
        $this->marta = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);

        $crear = fn ($nombre, $unidad, $stock, $minimo = '0') => $this->p[$nombre] = Producto::forceCreate([
            'comedor_id' => $this->comedor->id, 'nombre' => $nombre, 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', $unidad)->value('id'),
            'stock_actual' => $stock, 'stock_minimo' => $minimo,
        ])->id;
        $crear('Lentejas', 'kg', '10');
        $crear('Cebolla', 'kg', '40', '38');
        $crear('Zanahoria', 'kg', '10');
        $crear('Puré de tomate', 'u', '18');
        $crear('Arroz', 'kg', '20');

        $recetas = app(ServicioRecetas::class);
        $this->guiso = $recetas->crear($this->comedor, $carlos, ['nombre' => 'Guiso de lentejas', 'porciones_base' => 80, 'ingredientes' => [
            ['producto_id' => $this->p['Lentejas'], 'cantidad' => '5'],
            ['producto_id' => $this->p['Cebolla'], 'cantidad' => '3'],
            ['producto_id' => $this->p['Zanahoria'], 'cantidad' => '2'],
            ['producto_id' => $this->p['Puré de tomate'], 'cantidad' => '4'],
        ]]);
        $this->arroz = $recetas->crear($this->comedor, $carlos, ['nombre' => 'Arroz con pollo', 'porciones_base' => 50, 'ingredientes' => [
            ['producto_id' => $this->p['Arroz'], 'cantidad' => '4'],
        ]]);

        $almuerzo = $this->comedor->turnos()->where('nombre', 'Almuerzo')->value('id');
        app(ServicioProgramacion::class)->programar($this->comedor, $carlos, [
            'receta_id' => $this->guiso->id, 'turno_id' => $almuerzo, 'porciones_estimadas' => 80,
            'fecha_desde' => '2027-03-16', 'fecha_hasta' => '2027-03-16', 'dias_semana' => ServicioProgramacion::DIAS,
        ]);
        $this->menu = MenuProgramado::firstOrFail();

        $this->actingAs($this->marta, 'sanctum');
    }

    private function url(string $resto): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/{$resto}";
    }

    /** Confirmación con las cantidades teóricas para unas porciones (o las indicadas). */
    private function confirmacion(int $porciones = 78, array $reales = [], array $extra = []): array
    {
        $teoricas = ['Lentejas' => '4.875', 'Cebolla' => '2.925', 'Zanahoria' => '1.950', 'Puré de tomate' => '4'];

        return $extra + [
            'clave_idempotencia' => (string) Str::uuid(),
            'porciones_reales' => $porciones,
            'lineas' => collect($reales + $teoricas)->map(fn ($c, $nombre) => [
                'producto_id' => $this->p[$nombre], 'cantidad_real' => $c,
            ])->values()->all(),
        ];
    }

    private function stock(string $nombre): string
    {
        return Producto::find($this->p[$nombre])->stock_actual;
    }

    /** CP-COC-01: "hoy" es el de Buenos Aires, aunque el reloj del servidor esté en UTC. */
    public function test_menu_del_dia_segun_la_hora_de_buenos_aires(): void
    {
        // 01:30 UTC del 16/03 = 22:30 del 15/03 en Buenos Aires.
        $this->travelTo(Carbon::parse('2027-03-16 01:30', 'UTC'));
        $this->getJson($this->url('menu-del-dia'))->assertOk()
            ->assertJsonPath('fecha', '2027-03-15')->assertJsonCount(0, 'data');

        $this->travelTo(Carbon::parse('2027-03-16 09:00'));
        $this->getJson($this->url('menu-del-dia'))->assertOk()
            ->assertJsonPath('fecha', '2027-03-16')
            ->assertJsonPath('data.0.receta', 'Guiso de lentejas')
            ->assertJsonPath('data.0.se_puede_confirmar', true)
            // RN-04 para 80 porciones: lo mismo que la receta; Lentejas 5 de 10 → verde.
            ->assertJsonPath('data.0.ingredientes.0.cantidad_teorica', '5.000')
            ->assertJsonPath('data.0.ingredientes.0.semaforo', 'verde')
            // Cebolla: alcanza (3 de 40) pero queda 37, bajo el mínimo de 38 → amarillo.
            ->assertJsonPath('data.0.ingredientes.1.semaforo', 'amarillo');
    }

    /** CP-COC-02: confirmar con 78 porciones descuenta lo escalado (RN-04, RN-18). */
    public function test_confirmar_y_descontar_stock(): void
    {
        $respuesta = $this->postJson($this->url("menus/{$this->menu->id}/confirmacion"), $this->confirmacion())
            ->assertCreated()
            ->assertJsonPath('porciones_reales', 78)
            ->assertJsonPath('lineas.3.cantidad_teorica', '4.000'); // 3,9 latas → 4 (unidad entera)

        $this->assertSame(['5.125', '37.075', '8.050', '14.000'],
            [$this->stock('Lentejas'), $this->stock('Cebolla'), $this->stock('Zanahoria'), $this->stock('Puré de tomate')]);

        $movimientos = MovimientoStock::where('tipo', 'consumo')->get();
        $this->assertCount(4, $movimientos);
        $this->assertTrue($movimientos->every(fn ($m) => $m->consumo_detalle_id !== null && $m->usuario_id === $this->marta->id));

        $this->menu->refresh();
        $this->assertSame(EstadoMenu::Confirmado, $this->menu->estado);
        $this->getJson($this->url("menus/{$this->menu->id}"))->assertOk()
            ->assertJsonPath('estado', 'confirmado')
            ->assertJsonPath('consumo.id', $respuesta->json('id'))
            ->assertJsonPath('se_puede_confirmar', false);
    }

    /** CP-COC-03: si se usó más de lo registrado, el stock queda en 0 y el resto es "sin stock". */
    public function test_consumo_mayor_que_el_stock(): void
    {
        Producto::whereKey($this->p['Lentejas'])->update(['stock_actual' => '3']);

        // Sin "Confirmar igual", avisa y no graba nada.
        $this->postJson($this->url("menus/{$this->menu->id}/confirmacion"), $this->confirmacion())
            ->assertStatus(409)->assertJsonPath('codigo', 'stock_insuficiente');
        $this->assertSame('3.000', $this->stock('Lentejas'));

        $this->postJson($this->url("menus/{$this->menu->id}/confirmacion"), $this->confirmacion(extra: ['confirmar_sin_stock' => true]))
            ->assertCreated()
            ->assertJsonPath('lineas.0.cantidad_descontada', '3.000')
            ->assertJsonPath('lineas.0.cantidad_sin_stock', '1.875');
        $this->assertSame('0.000', $this->stock('Lentejas'));
    }

    /** CP-COC-09: cantidades de la receta solo hacia abajo (RN-20); más porciones recalculan. */
    public function test_cantidades_reales_solo_hacia_abajo(): void
    {
        $url = $this->url("menus/{$this->menu->id}/confirmacion");

        // 2. Más que la teórica: error y nada grabado.
        $this->postJson($url, $this->confirmacion(78, ['Lentejas' => '5.5']))
            ->assertStatus(422)->assertJsonPath('codigo', 'mas_que_la_receta');
        // 4. Un producto que la receta no tiene se puede agregar (RN-20, 17/12),
        // pero con cantidad: en 0 no tiene sentido y no se graba nada.
        $pedido = $this->confirmacion();
        $pedido['lineas'][] = ['producto_id' => $this->p['Arroz'], 'cantidad_real' => '0'];
        $this->postJson($url, $pedido)->assertStatus(422)->assertJsonPath('codigo', 'cantidad_invalida');
        $this->assertSame(EstadoMenu::Programado, $this->menu->refresh()->estado);

        // 3. Con 90 porciones la teórica de Lentejas es 5,625 (la app le pide la cuenta al servidor).
        $this->getJson($this->url("menus/{$this->menu->id}?porciones=90"))->assertOk()
            ->assertJsonPath('porciones_calculadas', 90)
            ->assertJsonPath('ingredientes.0.cantidad_teorica', '5.625');
        // 1. Bajar cantidades y quitar un ingrediente (Zanahoria = 0) no pide motivo.
        $this->postJson($url, $this->confirmacion(90, ['Lentejas' => '5.5', 'Cebolla' => '3,1', 'Zanahoria' => '0', 'Puré de tomate' => '4']))
            ->assertCreated()
            ->assertJsonPath('lineas.0.cantidad_teorica', '5.625')
            ->assertJsonPath('lineas.0.cantidad_real', '5.500')
            ->assertJsonPath('lineas.2.cantidad_descontada', '0.000');
        $this->assertSame('10.000', $this->stock('Zanahoria'));
        $this->assertSame(3, MovimientoStock::where('tipo', 'consumo')->count());
    }

    /** CP-COC-04: el mismo pedido dos veces no descuenta dos veces (RN-07); otra clave → 409. */
    public function test_confirmacion_repetida(): void
    {
        $url = $this->url("menus/{$this->menu->id}/confirmacion");
        $pedido = $this->confirmacion(extra: ['clave_idempotencia' => '3f1c2a9e-7b4d-4e8a-9c1f-5d6e7a8b9c0d']);

        $id = $this->postJson($url, $pedido)->assertCreated()->json('id');
        $this->postJson($url, $pedido)->assertOk()->assertJsonPath('id', $id);
        $this->assertSame('5.125', $this->stock('Lentejas'));

        $this->postJson($url, $this->confirmacion())->assertStatus(409)->assertJsonPath('codigo', 'ya_confirmado');
    }

    /** CP-COC-05: si falla a mitad de camino, no queda nada grabado (rollback). */
    public function test_confirmar_es_todo_o_nada(): void
    {
        $contador = 0;
        MovimientoStock::creating(function () use (&$contador) {
            if (++$contador === 3) {
                throw new RuntimeException('Falla simulada al grabar el tercer movimiento');
            }
        });

        $this->withoutExceptionHandling();
        try {
            $this->postJson($this->url("menus/{$this->menu->id}/confirmacion"), $this->confirmacion());
            $this->fail('Tenía que fallar');
        } catch (RuntimeException) {
            // esperado
        }

        $this->assertSame(EstadoMenu::Programado, $this->menu->refresh()->estado);
        $this->assertSame('10.000', $this->stock('Lentejas'));
        $this->assertSame(0, MovimientoStock::count());
        $this->assertSame(0, ConsumoDetalle::count());
    }

    /** CP-COC-06: cambiar la receta del día exige motivo y guarda la original. */
    public function test_cambiar_la_receta_del_dia(): void
    {
        $url = $this->url("menus/{$this->menu->id}/cambio-receta");
        $this->postJson($url, ['receta_id' => $this->arroz->id])->assertStatus(422)->assertJsonValidationErrors('motivo', 'errores');

        $this->postJson($url, ['receta_id' => $this->arroz->id, 'motivo' => 'No alcanzan las lentejas'])->assertOk()
            ->assertJsonPath('receta', 'Arroz con pollo')
            ->assertJsonPath('receta_original', 'Guiso de lentejas')
            ->assertJsonPath('cambiado', true)
            ->assertJsonPath('ingredientes.0.producto', 'Arroz');

        $this->menu->refresh();
        $this->assertSame($this->guiso->id, $this->menu->receta_original_id);
        $this->assertSame($this->marta->id, $this->menu->cambiado_por);
    }

    /** CP-COC-07 (pasos 2 y 3): "no se cocinó" y el límite de 7 días para confirmar. */
    public function test_no_realizado_y_menus_viejos(): void
    {
        $this->postJson($this->url("menus/{$this->menu->id}/no-realizado"), ['motivo' => 'Corte de gas'])->assertOk()
            ->assertJsonPath('estado', 'no_realizado');
        $this->assertSame('10.000', $this->stock('Lentejas'));
        $this->postJson($this->url("menus/{$this->menu->id}/confirmacion"), $this->confirmacion())->assertStatus(409);

        // Un menú de hace 8 días sin confirmar: Cocina no puede, el Administrador sí.
        $viejo = MenuProgramado::forceCreate([
            'comedor_id' => $this->comedor->id, 'turno_id' => $this->menu->turno_id, 'fecha' => '2027-03-08',
            'receta_id' => $this->guiso->id, 'porciones_estimadas' => 78, 'estado' => 'programado',
        ]);
        $this->postJson($this->url("menus/{$viejo->id}/confirmacion"), $this->confirmacion())
            ->assertStatus(409)->assertJsonPath('codigo', 'estado_invalido');
        $this->actingAs($this->comedor->propietario, 'sanctum')
            ->postJson($this->url("menus/{$viejo->id}/confirmacion"), $this->confirmacion())->assertCreated();

        // Un menú de mañana todavía no se confirma.
        $manana = MenuProgramado::forceCreate([
            'comedor_id' => $this->comedor->id, 'turno_id' => $this->menu->turno_id, 'fecha' => '2027-03-17',
            'receta_id' => $this->guiso->id, 'porciones_estimadas' => 78, 'estado' => 'programado',
        ]);
        $this->postJson($this->url("menus/{$manana->id}/confirmacion"), $this->confirmacion())->assertStatus(409);
    }

    /** CU-04 FA3: cocinar sin programación crea un menú "no planificado" en un turno libre. */
    public function test_cocinar_sin_programar(): void
    {
        $merienda = $this->comedor->turnos()->where('nombre', 'Merienda')->value('id');
        $almuerzo = $this->menu->turno_id;

        $this->postJson($this->url('menus'), ['receta_id' => $this->arroz->id, 'turno_id' => $almuerzo, 'porciones' => 50])
            ->assertStatus(409)->assertJsonPath('codigo', 'turno_ocupado');

        $id = $this->postJson($this->url('menus'), ['receta_id' => $this->arroz->id, 'turno_id' => $merienda, 'porciones' => 50])
            ->assertCreated()->assertJsonPath('no_planificado', true)->assertJsonPath('fecha', '2027-03-16')->json('id');

        $this->postJson($this->url("menus/{$id}/confirmacion"), [
            'clave_idempotencia' => (string) Str::uuid(), 'porciones_reales' => 50,
            'lineas' => [['producto_id' => $this->p['Arroz'], 'cantidad_real' => '4']],
        ])->assertCreated();
        $this->assertSame('16.000', $this->stock('Arroz'));
    }

    /** STOCK y LECTURA ven el menú del día pero no confirman. */
    public function test_permisos_de_cocina(): void
    {
        $lectura = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);
        $this->actingAs($lectura, 'sanctum');
        $this->getJson($this->url('menu-del-dia'))->assertOk()
            ->assertJsonPath('data.0.se_puede_confirmar', false)
            ->assertJsonPath('data.0.motivo_no_confirmable', 'No tenés permiso para confirmar menús.');
        $this->postJson($this->url("menus/{$this->menu->id}/confirmacion"), $this->confirmacion())->assertForbidden();
    }
}
