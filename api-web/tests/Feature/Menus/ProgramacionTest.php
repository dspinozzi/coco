<?php

namespace Tests\Feature\Menus;

use App\Enums\CodigoRol;
use App\Enums\EstadoMenu;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Models\Programacion;
use App\Models\Receta;
use App\Models\Turno;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioRecetas;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Programación de menús, calendario y borrado protegido (CU-02, CU-22,
 * RN-04, RN-11, RN-12, RN-13). Casos de prueba CP-MEN-03 a CP-MEN-07, con
 * los mismos datos del documento 09-casos-de-prueba.md: "hoy" es el
 * martes 16/03/2027.
 */
class ProgramacionTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $planificadora;

    private Receta $guiso;

    private Receta $arroz;

    private Turno $almuerzo;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-16 10:00'));

        $this->comedor = $this->crearComedor();
        $this->planificadora = $this->sumarAlComedor($this->comedor, [CodigoRol::Menu]);
        $this->actingAs($this->planificadora, 'sanctum');
        $this->almuerzo = $this->comedor->turnos()->where('nombre', 'Almuerzo')->firstOrFail();

        // Precondición de CP-MEN-06: Lentejas 0 kg, Cebolla 40 kg, Zanahoria 10 kg, Puré 18 u.
        $p = fn ($nombre, $unidad, $stock, $minimo = '0') => $this->comedor->productos()->forceCreate([
            'comedor_id' => $this->comedor->id, 'nombre' => $nombre, 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', $unidad)->value('id'),
            'stock_actual' => $stock, 'stock_minimo' => $minimo,
        ])->id;
        $lentejas = $p('Lentejas', 'kg', '0');
        $cebolla = $p('Cebolla', 'kg', '40', '5');
        $zanahoria = $p('Zanahoria', 'kg', '10');
        $pure = $p('Puré de tomate', 'u', '18');
        $arroz = $p('Arroz', 'kg', '50');

        $recetas = app(ServicioRecetas::class);
        $this->guiso = $recetas->crear($this->comedor, $this->planificadora, [
            'nombre' => 'Guiso de lentejas', 'porciones_base' => 80, 'ingredientes' => [
                ['producto_id' => $lentejas, 'cantidad' => '5'],
                ['producto_id' => $cebolla, 'cantidad' => '3'],
                ['producto_id' => $zanahoria, 'cantidad' => '2'],
                ['producto_id' => $pure, 'cantidad' => '4'],
            ]]);
        $this->arroz = $recetas->crear($this->comedor, $this->planificadora, [
            'nombre' => 'Arroz con pollo', 'porciones_base' => 50, 'ingredientes' => [
                ['producto_id' => $arroz, 'cantidad' => '4'],
            ]]);
    }

    private function url(string $resto): string
    {
        return "/api/v1/comedores/{$this->comedor->id}/{$resto}";
    }

    private function datos(array $cambios = []): array
    {
        return $cambios + [
            'receta_id' => $this->guiso->id,
            'turno_id' => $this->almuerzo->id,
            'porciones_estimadas' => 80,
            'fecha_desde' => '2027-03-22',
            'fecha_hasta' => '2027-04-30',
            'dias_semana' => ['lun', 'mie'],
        ];
    }

    /** CP-MEN-03: rango + días tildados → un menú por fecha; y un solo día. */
    public function test_programar_por_rango_y_dias(): void
    {
        $this->postJson($this->url('programaciones'), $this->datos())
            ->assertCreated()
            ->assertJson(['dias_generados' => 12, 'reemplazados' => 0, 'salteados' => 0]);

        $this->assertSame(12, MenuProgramado::where('estado', 'programado')->count());
        $this->assertSame(12, Programacion::first()->dias_generados);
        $this->assertSame('lun,mie', Programacion::first()->dias_semana);

        // Un solo día: desde = hasta (o "hasta" vacío).
        $merienda = $this->comedor->turnos()->where('nombre', 'Merienda')->firstOrFail();
        $this->postJson($this->url('programaciones'), $this->datos([
            'receta_id' => $this->arroz->id, 'turno_id' => $merienda->id,
            'fecha_desde' => '2027-03-23', 'fecha_hasta' => null,
            'dias_semana' => ServicioProgramacionDias::TODOS,
        ]))->assertCreated()->assertJsonPath('dias_generados', 1);

        // Calendario (CU-22): el 22/03 y el 24/03 tienen almuerzo; filtro por turno.
        $this->getJson($this->url('menus?desde=2027-03-22&hasta=2027-03-28'))
            ->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonPath('data.0.fecha', '2027-03-22')
            ->assertJsonPath('data.0.receta', 'Guiso de lentejas')
            ->assertJsonPath('data.0.estado', 'programado');
        $this->getJson($this->url("menus?desde=2027-03-22&hasta=2027-03-28&turno={$merienda->id}"))
            ->assertOk()->assertJsonCount(1, 'data');
    }

    /** CP-MEN-04: día ocupado → 409 si no se elige; saltear o reemplazar. */
    public function test_choque_saltear_o_reemplazar(): void
    {
        $this->postJson($this->url('programaciones'), $this->datos([
            'receta_id' => $this->arroz->id, 'fecha_desde' => '2027-03-24', 'fecha_hasta' => '2027-03-24',
        ]))->assertCreated();

        $rango = ['fecha_desde' => '2027-03-22', 'fecha_hasta' => '2027-03-31'];

        // La simulación muestra el choque.
        $this->postJson($this->url('programaciones/simulacion'), $this->datos($rango))
            ->assertOk()->assertJsonCount(4, 'fechas')
            ->assertJsonPath('choques.0.fecha', '2027-03-24')
            ->assertJsonPath('choques.0.receta_actual', 'Arroz con pollo')
            ->assertJsonPath('choques.0.se_puede_reemplazar', true);

        // Sin decidir: 409 y no se guarda nada.
        $this->postJson($this->url('programaciones'), $this->datos($rango))
            ->assertStatus(409)->assertJsonPath('codigo', 'hay_choques');
        $this->assertSame(1, Programacion::count());

        // Saltear: 3 menús nuevos; el 24/03 sigue con Arroz con pollo.
        $this->postJson($this->url('programaciones'), $this->datos($rango + ['si_hay_choque' => 'saltear']))
            ->assertCreated()->assertJson(['dias_generados' => 3, 'salteados' => 1]);
        $this->assertSame($this->arroz->id, $this->menuDel('2027-03-24')->receta_id);

        // Reemplazar: los 4 días ya tienen menú; el de Arroz pasa a cancelado.
        $this->postJson($this->url('programaciones'), $this->datos($rango + ['si_hay_choque' => 'reemplazar']))
            ->assertCreated()->assertJson(['dias_generados' => 4, 'reemplazados' => 4]);
        $this->assertSame($this->guiso->id, $this->menuDel('2027-03-24')->receta_id);
        $this->assertSame(1, MenuProgramado::where('receta_id', $this->arroz->id)->where('estado', 'cancelado')->count());
    }

    /** Un menú confirmado nunca se reemplaza: siempre se saltea (RN-05). */
    public function test_confirmado_no_se_reemplaza(): void
    {
        $this->postJson($this->url('programaciones'), $this->datos(['fecha_desde' => '2027-03-22', 'fecha_hasta' => '2027-03-22']))
            ->assertCreated();
        $this->menuDel('2027-03-22')->forceFill(['estado' => EstadoMenu::Confirmado])->save();

        $this->postJson($this->url('programaciones'), $this->datos([
            'receta_id' => $this->arroz->id, 'fecha_desde' => '2027-03-22', 'fecha_hasta' => '2027-03-22',
            'si_hay_choque' => 'reemplazar',
        ]))->assertStatus(422)->assertJsonPath('codigo', 'nada_para_programar');

        $this->assertSame($this->guiso->id, $this->menuDel('2027-03-22')->receta_id);
        $this->assertSame(1, Programacion::count()); // la programación vacía no quedó guardada
    }

    /** CP-MEN-05: fechas fuera de rango y ningún día generado (RN-12, E2). */
    public function test_fechas_fuera_de_rango(): void
    {
        $this->postJson($this->url('programaciones'), $this->datos(['fecha_desde' => '2027-03-15']))
            ->assertStatus(422)->assertJsonPath('codigo', 'fecha_pasada');
        $this->postJson($this->url('programaciones'), $this->datos(['fecha_hasta' => '2028-01-02']))
            ->assertStatus(422)->assertJsonPath('codigo', 'fuera_del_anio');
        $this->postJson($this->url('programaciones'), $this->datos(['fecha_desde' => '2027-04-10', 'fecha_hasta' => '2027-04-01']))
            ->assertStatus(422)->assertJsonPath('codigo', 'rango_invalido');
        // Del 1/3... (en el futuro) del 18/03 al 20/03 no hay ningún lunes.
        $this->postJson($this->url('programaciones'), $this->datos([
            'fecha_desde' => '2027-03-18', 'fecha_hasta' => '2027-03-20', 'dias_semana' => ['lun'],
        ]))->assertStatus(422)->assertJsonPath('codigo', 'sin_fechas');
        $this->postJson($this->url('programaciones'), $this->datos(['dias_semana' => []]))
            ->assertStatus(422)->assertJsonValidationErrors('dias_semana', 'errores');

        $this->assertSame(0, MenuProgramado::count());
    }

    /** CP-MEN-06: mercadería estimada (RN-04) contra el stock, con semáforo. */
    public function test_mercaderia_estimada(): void
    {
        $necesidades = collect($this->postJson($this->url('programaciones/simulacion'), $this->datos())
            ->assertOk()->json('necesidades'))->keyBy('producto');

        $this->assertSame(['60.000', 'rojo'], [$necesidades['Lentejas']['necesario'], $necesidades['Lentejas']['semaforo']]);
        // 36 kg de 40: alcanza, pero quedan 4 kg y el mínimo es 5 → amarillo.
        $this->assertSame(['36.000', 'amarillo'], [$necesidades['Cebolla']['necesario'], $necesidades['Cebolla']['semaforo']]);
        $this->assertSame(['24.000', 'rojo'], [$necesidades['Zanahoria']['necesario'], $necesidades['Zanahoria']['semaforo']]);
        $this->assertSame(['48.000', 'rojo'], [$necesidades['Puré de tomate']['necesario'], $necesidades['Puré de tomate']['semaforo']]);

        // Simular no guarda nada.
        $this->assertSame(0, MenuProgramado::count());
    }

    /** CP-MEN-07: quitar de varios días con vista previa, cantidad escrita y deshacer. */
    public function test_quitar_de_varios_dias_y_deshacer(): void
    {
        $this->postJson($this->url('programaciones'), $this->datos())->assertCreated();
        // Pasa una semana: hoy es 23/03 y el 22/03 quedó confirmado.
        $this->travelTo(Carbon::parse('2027-03-23 09:00'));
        $this->menuDel('2027-03-22')->forceFill(['estado' => EstadoMenu::Confirmado])->save();
        $menu = $this->menuDel('2027-03-29');

        $pedido = ['menu_id' => $menu->id, 'alcance' => 'toda_la_carga'];
        $this->postJson($this->url('cancelaciones-menus/vista-previa'), $pedido)
            ->assertOk()->assertJson(['cantidad' => 11, 'desde' => '2027-03-24', 'hasta' => '2027-04-28']);

        // Cantidad equivocada: no se quita nada.
        $this->postJson($this->url('cancelaciones-menus'), $pedido + ['cantidad_confirmada' => 10])
            ->assertStatus(422)->assertJsonPath('codigo', 'cantidad_no_coincide');
        $this->assertSame(0, MenuProgramado::where('estado', 'cancelado')->count());

        $lote = $this->postJson($this->url('cancelaciones-menus'), $pedido + ['cantidad_confirmada' => 11])
            ->assertCreated()->assertJsonPath('cantidad', 11)->json('lote');
        $cancelados = MenuProgramado::where('cancelacion_lote', $lote)->get();
        $this->assertCount(11, $cancelados);
        $this->assertTrue($cancelados->every(fn ($m) => $m->cancelado_por === $this->planificadora->id));
        $this->assertSame(EstadoMenu::Confirmado, $this->menuDel('2027-03-22')->estado);

        // Mientras tanto alguien programó Arroz el 31/03: ese día no se restaura.
        $this->postJson($this->url('programaciones'), $this->datos([
            'receta_id' => $this->arroz->id, 'fecha_desde' => '2027-03-31', 'fecha_hasta' => '2027-03-31',
        ]))->assertCreated();

        $this->deleteJson($this->url("cancelaciones-menus/{$lote}"))
            ->assertOk()->assertJson(['restaurados' => 10, 'no_restaurados' => ['2027-03-31']]);
        $this->assertSame(EstadoMenu::Programado, $this->menuDel('2027-03-24')->estado);
    }

    /** CU-02 FA2: modificar un día solo si está programado; LECTURA no programa. */
    public function test_modificar_un_dia_y_permisos(): void
    {
        $this->postJson($this->url('programaciones'), $this->datos(['fecha_hasta' => '2027-03-24']))->assertCreated();
        $menu = $this->menuDel('2027-03-22');

        $this->patchJson($this->url("menus/{$menu->id}"), ['receta_id' => $this->arroz->id, 'porciones_estimadas' => 60])
            ->assertOk()->assertJsonPath('receta', 'Arroz con pollo')->assertJsonPath('porciones_estimadas', 60);

        $menu->forceFill(['estado' => EstadoMenu::NoRealizado])->save();
        $this->patchJson($this->url("menus/{$menu->id}"), ['porciones_estimadas' => 70])
            ->assertStatus(409)->assertJsonPath('codigo', 'estado_invalido');

        $lectura = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);
        $this->actingAs($lectura, 'sanctum');
        $this->getJson($this->url('menus?desde=2027-03-01&hasta=2027-03-31'))->assertOk()->assertJsonCount(2, 'data');
        $this->postJson($this->url('programaciones'), $this->datos())->assertForbidden();
        $this->postJson($this->url('cancelaciones-menus'), ['menu_id' => $menu->id, 'alcance' => 'solo_este', 'cantidad_confirmada' => 1])
            ->assertForbidden();
    }

    private function menuDel(string $fecha): MenuProgramado
    {
        return MenuProgramado::vigentes()->where('turno_id', $this->almuerzo->id)
            ->whereDate('fecha', $fecha)->firstOrFail();
    }
}

/** Atajo legible para "todos los días tildados" (valor por defecto del formulario). */
final class ServicioProgramacionDias
{
    public const TODOS = ['lun', 'mar', 'mie', 'jue', 'vie', 'sab', 'dom'];
}
