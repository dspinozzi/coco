<?php

namespace Tests\Feature\Avisos;

use App\Enums\CodigoRol;
use App\Enums\EstadoMenu;
use App\Enums\TipoAviso;
use App\Enums\TipoMovimiento;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\MenuProgramado;
use App\Models\Notificacion;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use App\Servicios\ServicioRecetas;
use App\Servicios\ServicioStock;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Avisos (CU-05 a CU-08, CU-23 a CU-25, RN-09, RN-10). Casos de prueba
 * CP-STK-09, CP-COC-06 (paso 3), CP-COC-07, CP-COC-08 y CP-NOT-01, con los
 * datos de 09-casos-de-prueba.md: hoy es el martes 16/03/2027.
 *
 * Personas: Ana (propietaria, ADMIN), Carlos (MENU), Marta (COCINA),
 * Sergio (STOCK) y Lucía (LECTURA).
 */
class AvisosTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $ana;

    private Usuario $carlos;

    private Usuario $marta;

    private Usuario $sergio;

    private Usuario $lucia;

    private Receta $guiso;

    private Receta $arroz;

    /** @var array<string, Producto> */
    private array $p = [];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2027-03-16 09:00'));

        $this->comedor = $this->crearComedor();
        $this->ana = $this->comedor->propietario;
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Menu]);
        $this->marta = $this->sumarAlComedor($this->comedor, [CodigoRol::Cocina]);
        $this->sergio = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock]);
        $this->lucia = $this->sumarAlComedor($this->comedor, [CodigoRol::Lectura]);

        foreach ([['Leche', 'l', '25', '20'], ['Lentejas', 'kg', '10', '0'], ['Arroz', 'kg', '20', '0'], ['Puré de tomate', 'u', '18', '0']] as [$nombre, $unidad, $stock, $minimo]) {
            $this->p[$nombre] = Producto::forceCreate([
                'comedor_id' => $this->comedor->id, 'nombre' => $nombre, 'categoria_id' => CategoriaProducto::value('id'),
                'unidad_medida_id' => UnidadMedida::where('codigo', $unidad)->value('id'),
                'stock_actual' => $stock, 'stock_minimo' => $minimo,
            ]);
        }

        $recetas = app(ServicioRecetas::class);
        $this->guiso = $recetas->crear($this->comedor, $this->carlos, ['nombre' => 'Guiso de lentejas', 'porciones_base' => 80, 'ingredientes' => [
            ['producto_id' => $this->p['Lentejas']->id, 'cantidad' => '5'],
        ]]);
        $this->arroz = $recetas->crear($this->comedor, $this->carlos, ['nombre' => 'Arroz con pollo', 'porciones_base' => 50, 'ingredientes' => [
            ['producto_id' => $this->p['Arroz']->id, 'cantidad' => '4'],
        ]]);
    }

    /** Programa un menú en el almuerzo de una fecha (el servicio solo deja programar a futuro, así que se crea directo). */
    private function menu(string $fecha, ?Receta $receta = null): MenuProgramado
    {
        return MenuProgramado::forceCreate([
            'comedor_id' => $this->comedor->id,
            'turno_id' => $this->comedor->turnos()->where('nombre', 'Almuerzo')->value('id'),
            'fecha' => $fecha,
            'receta_id' => ($receta ?? $this->guiso)->id,
            'porciones_estimadas' => 80,
            'estado' => EstadoMenu::Programado,
        ]);
    }

    /** @return array<int> ids de quienes recibieron el aviso */
    private function destinatarios(Notificacion $aviso): array
    {
        return DB::table('notificacion_destinatarios')->where('notificacion_id', $aviso->id)
            ->orderBy('usuario_id')->pluck('usuario_id')->all();
    }

    private function ids(Usuario ...$usuarios): array
    {
        return collect($usuarios)->pluck('id')->sort()->values()->all();
    }

    private function movimiento(string $producto, TipoMovimiento $tipo, string $cantidad): void
    {
        app(ServicioStock::class)->registrarMovimiento($this->p[$producto]->fresh(), $this->sergio, $tipo,
            ['cantidad' => $cantidad, 'observacion' => 'Prueba']);
    }

    // ------------------------------------------------------------ CU-05

    /** CP-STK-09: una sola alerta abierta por producto, que se actualiza y se cierra sola. */
    public function test_alerta_de_stock_bajo_una_sola_abierta(): void
    {
        $this->movimiento('Leche', TipoMovimiento::Merma, '10'); // 25 → 15 (mínimo 20)

        $alerta = Notificacion::where('tipo', TipoAviso::StockBajo)->sole();
        $this->assertSame('Stock bajo: Leche', $alerta->titulo);
        $this->assertStringContainsString('Quedan 15 l de Leche (mínimo 20 l)', $alerta->mensaje);
        // Para ADMIN, STOCK y MENU; no para COCINA ni LECTURA.
        $this->assertSame($this->ids($this->ana, $this->carlos, $this->sergio), $this->destinatarios($alerta));

        // Carlos la lee; otro egreso la actualiza y vuelve a quedar sin leer (FA1).
        DB::table('notificacion_destinatarios')->where('usuario_id', $this->carlos->id)->update(['leida_at' => now()]);
        $this->movimiento('Leche', TipoMovimiento::Merma, '5'); // 15 → 10
        $this->assertSame(1, Notificacion::count());
        $alerta->refresh();
        $this->assertStringContainsString('Quedan 10 l', $alerta->mensaje);
        $this->assertNotNull($alerta->actualizada_at);
        $this->assertNull(DB::table('notificacion_destinatarios')->where('usuario_id', $this->carlos->id)->value('leida_at'));

        // Sin stock: la misma alerta cambia de tipo.
        $this->movimiento('Leche', TipoMovimiento::Merma, '10');
        $this->assertSame(TipoAviso::SinStock, $alerta->refresh()->tipo);
        $this->assertSame(1, Notificacion::count());

        // FA2: un ingreso que supera el mínimo la cierra.
        $this->movimiento('Leche', TipoMovimiento::Compra, '30');
        $this->assertNotNull($alerta->refresh()->cerrada_at);

        // Si vuelve a bajar, se abre una NUEVA (la cerrada queda en la bandeja).
        $this->movimiento('Leche', TipoMovimiento::Merma, '15');
        $this->assertSame(2, Notificacion::count());
        $this->assertSame(1, Notificacion::abiertas()->count());
    }

    /** Paso 4: la alerta dice para qué menús de los próximos días se necesita el producto. */
    public function test_la_alerta_de_stock_nombra_los_proximos_menus_que_lo_usan(): void
    {
        $this->menu('2027-03-17');
        $this->movimiento('Lentejas', TipoMovimiento::Merma, '10'); // queda en 0

        $alerta = Notificacion::where('tipo', TipoAviso::SinStock)->sole();
        $this->assertSame('No queda Lentejas. Se necesita para: Guiso de lentejas (miércoles 17/03).', $alerta->mensaje);
    }

    /** La confirmación de un menú también dispara CU-05 (CU-04 paso 9). */
    public function test_confirmar_un_menu_genera_la_alerta_de_stock(): void
    {
        $menu = $this->menu('2027-03-16');
        $this->actingAs($this->marta, 'sanctum')
            ->postJson("/api/v1/comedores/{$this->comedor->id}/menus/{$menu->id}/confirmacion", [
                'clave_idempotencia' => (string) Str::uuid(),
                'porciones_reales' => 80,
                'lineas' => [['producto_id' => $this->p['Lentejas']->id, 'cantidad_real' => '5']],
            ])->assertCreated();

        // 10 - 5 = 5 kg con mínimo 0: no hay alerta. Lo mismo otra vez deja 0: sin stock.
        $this->assertSame(0, Notificacion::count());
        $menu2 = $this->menu('2027-03-15');
        $this->postJson("/api/v1/comedores/{$this->comedor->id}/menus/{$menu2->id}/confirmacion", [
            'clave_idempotencia' => (string) Str::uuid(),
            'porciones_reales' => 80,
            'lineas' => [['producto_id' => $this->p['Lentejas']->id, 'cantidad_real' => '5']],
        ])->assertCreated();
        $this->assertSame(TipoAviso::SinStock, Notificacion::sole()->tipo);
    }

    // ------------------------------------------------------------ CU-06

    /** CP-COC-06 paso 3: el cambio de receta avisa al equipo, salvo a quien lo hizo. */
    public function test_cambiar_la_receta_avisa_al_equipo(): void
    {
        $menu = $this->menu('2027-03-16');
        $this->actingAs($this->marta, 'sanctum')
            ->postJson("/api/v1/comedores/{$this->comedor->id}/menus/{$menu->id}/cambio-receta", [
                'receta_id' => $this->arroz->id, 'motivo' => 'No alcanzan las lentejas',
            ])->assertOk();

        $aviso = Notificacion::where('tipo', TipoAviso::MenuCambiado)->sole();
        $this->assertSame($this->marta->id, $aviso->creada_por);
        $this->assertStringContainsString('cambió el Almuerzo del martes 16/03: Arroz con pollo en lugar de Guiso de lentejas. Motivo: No alcanzan las lentejas', $aviso->mensaje);
        $this->assertSame($this->ids($this->ana, $this->carlos, $this->sergio), $this->destinatarios($aviso));

        // En la bandeja de la API va la fecha del menú, para que la app abra ese día.
        $this->actingAs($this->ana, 'sanctum')->getJson("/api/v1/comedores/{$this->comedor->id}/avisos")
            ->assertJsonPath('data.0.menu_id', $menu->id)
            ->assertJsonPath('data.0.menu_fecha', '2027-03-16');
    }

    /** Cocinar sin programar avisa al confirmar (CU-04 FA3 → CU-06). */
    public function test_cocinar_sin_programar_avisa_al_confirmar(): void
    {
        $this->actingAs($this->marta, 'sanctum');
        $menuId = $this->postJson("/api/v1/comedores/{$this->comedor->id}/menus", [
            'receta_id' => $this->arroz->id,
            'turno_id' => $this->comedor->turnos()->where('nombre', 'Almuerzo')->value('id'),
            'porciones' => 50,
        ])->assertCreated()->json('id');
        $this->assertSame(0, Notificacion::count());

        $this->postJson("/api/v1/comedores/{$this->comedor->id}/menus/{$menuId}/confirmacion", [
            'clave_idempotencia' => (string) Str::uuid(),
            'porciones_reales' => 50,
            'lineas' => [['producto_id' => $this->p['Arroz']->id, 'cantidad_real' => '4']],
        ])->assertCreated();

        $aviso = Notificacion::where('tipo', TipoAviso::MenuCambiado)->sole();
        $this->assertStringContainsString('cocinó Arroz con pollo en el Almuerzo del martes 16/03, que no estaba programado (50 porciones)', $aviso->mensaje);
    }

    // ------------------------------------------------------------ CU-08

    /** CP-COC-07: el menú de ayer sin confirmar avisa a la hora de avisos y se cierra al resolverlo. */
    public function test_menu_sin_confirmar(): void
    {
        $menu = $this->menu('2027-03-15');

        // Paso 1: la tarea de las 7:00 del 16/03 (la hora de avisos por defecto).
        $this->travelTo(Carbon::parse('2027-03-16 07:00'));
        $this->artisan('coco:avisos-diarios')->assertSuccessful();
        $aviso = Notificacion::where('tipo', TipoAviso::MenuSinConfirmar)->sole();
        $this->assertSame('El menú Guiso de lentejas (Almuerzo, lunes 15/03) no se confirmó. ¿Se cocinó?', $aviso->mensaje);
        $this->assertSame($this->ids($this->ana, $this->carlos, $this->marta), $this->destinatarios($aviso));

        // A otra hora no corre; y correrla de nuevo el mismo día no duplica.
        $this->travelTo(Carbon::parse('2027-03-16 08:00'));
        $this->artisan('coco:avisos-diarios --todos')->assertSuccessful();
        $this->assertSame(1, Notificacion::count());

        // Paso 2: "No se cocinó" cierra el aviso para todos y avisa el cambio (CU-06).
        $this->actingAs($this->marta, 'sanctum')
            ->postJson("/api/v1/comedores/{$this->comedor->id}/menus/{$menu->id}/no-realizado", ['motivo' => 'Corte de gas'])
            ->assertOk();
        $this->assertNotNull($aviso->refresh()->cerrada_at);
        $this->assertStringContainsString('no se cocinó. Motivo: Corte de gas',
            Notificacion::where('tipo', TipoAviso::MenuNoRealizado)->sole()->mensaje);
    }

    /** CP-COC-07 paso 3: desde el día 8 el aviso queda solo para el Administrador. */
    public function test_menu_sin_confirmar_viejo_queda_solo_para_el_administrador(): void
    {
        $this->menu('2027-03-09'); // 7 días antes del 16/03: todavía lo pueden resolver todos
        $this->artisan('coco:avisos-diarios --todos');
        $aviso = Notificacion::sole();
        $this->assertSame($this->ids($this->ana, $this->carlos, $this->marta), $this->destinatarios($aviso));

        $this->travelTo(Carbon::parse('2027-03-17 07:00')); // día 8
        $this->artisan('coco:avisos-diarios');
        $this->assertSame($this->ids($this->ana), $this->destinatarios($aviso->refresh()));
        $this->assertStringContainsString('solo el Administrador puede resolverlo', $aviso->mensaje);
    }

    /** El Administrador puede apagar el aviso de menú sin confirmar para todo el comedor (CU-17). */
    public function test_menu_sin_confirmar_apagado_por_el_administrador(): void
    {
        $this->comedor->forceFill(['alerta_menu_sin_confirmar' => false])->save();
        $this->menu('2027-03-15');
        $this->artisan('coco:avisos-diarios --todos');
        $this->assertSame(0, Notificacion::count());
    }

    // ------------------------------------------------------------ CU-07 y CU-25

    /** CP-COC-08: un aviso diario por vencer y la preferencia personal (RN-10). */
    public function test_aviso_por_vencer_y_preferencia_personal(): void
    {
        $this->travelTo(Carbon::parse('2027-03-13 07:00'));
        $this->p['Puré de tomate']->forceFill(['fecha_vencimiento' => '2027-03-20'])->save();
        $this->p['Leche']->forceFill(['fecha_vencimiento' => '2027-03-12'])->save(); // ya vencida

        $this->artisan('coco:avisos-diarios');
        $aviso = Notificacion::where('tipo', TipoAviso::PorVencer)->sole();
        $this->assertSame('Por vencer: Puré de tomate 18 u (vence el 20/03). Vencidos (registrá la merma): Leche 25 l (venció el 12/03).', $aviso->mensaje);
        $this->assertSame($this->ids($this->ana, $this->carlos, $this->marta, $this->sergio), $this->destinatarios($aviso));

        // Marta lo apaga desde su perfil (API de la app).
        $this->actingAs($this->marta, 'sanctum')
            ->putJson("/api/v1/comedores/{$this->comedor->id}/preferencias-avisos", ['avisos' => [['tipo' => 'por_vencer', 'activo' => false]]])
            ->assertOk()
            ->assertJsonFragment(['tipo' => 'por_vencer', 'activo' => false]);

        // Al día siguiente no lo recibe; los demás sí. Y es uno solo por día.
        $this->travelTo(Carbon::parse('2027-03-14 07:00'));
        $this->artisan('coco:avisos-diarios');
        $this->artisan('coco:avisos-diarios --todos');
        $segundo = Notificacion::where('tipo', TipoAviso::PorVencer)->latest('id')->first();
        $this->assertSame(2, Notificacion::where('tipo', TipoAviso::PorVencer)->count());
        $this->assertSame($this->ids($this->ana, $this->carlos, $this->sergio), $this->destinatarios($segundo));

        // Si lo vuelve a prender, se borra la excepción (sin fila = activado).
        $this->putJson("/api/v1/comedores/{$this->comedor->id}/preferencias-avisos", ['avisos' => [['tipo' => 'por_vencer', 'activo' => true]]]);
        $this->assertSame(0, DB::table('preferencias_notificacion')->count());
    }

    /** CU-25 FA3: si el Administrador apagó el aviso de vencimiento, nadie lo recibe y la preferencia aparece bloqueada. */
    public function test_vencimiento_apagado_para_el_comedor(): void
    {
        $this->comedor->forceFill(['alerta_vencimiento' => false])->save();
        $this->p['Puré de tomate']->forceFill(['fecha_vencimiento' => '2027-03-17'])->save();
        $this->artisan('coco:avisos-diarios --todos');
        $this->assertSame(0, Notificacion::count());

        $this->actingAs($this->marta, 'sanctum')
            ->getJson("/api/v1/comedores/{$this->comedor->id}/preferencias-avisos")
            ->assertOk()
            ->assertJsonFragment(['tipo' => 'por_vencer', 'activo' => true, 'bloqueado_por_comedor' => true])
            // Marta (COCINA) no recibe avisos de stock bajo: no le aparecen.
            ->assertJsonMissing(['tipo' => 'stock_bajo']);
    }

    // ------------------------------------------------------------ CU-23 y CU-24

    /** CP-NOT-01: aviso manual a un rol; bandeja con contador; marcar leído. */
    public function test_aviso_manual_y_bandeja(): void
    {
        $url = "/api/v1/comedores/{$this->comedor->id}/avisos";
        $this->actingAs($this->carlos, 'sanctum')
            ->postJson($url, ['titulo' => 'Mañana no hay gas', 'mensaje' => 'Cocinamos en la parroquia.', 'roles' => ['COCINA', 'ADMIN']])
            ->assertCreated()
            ->assertJson(['destinatarios' => 2]);

        $this->movimiento('Leche', TipoMovimiento::Merma, '10'); // alerta de stock para Ana, Carlos y Sergio

        $this->actingAs($this->ana, 'sanctum');
        $bandeja = $this->getJson($url)->assertOk()
            ->assertJsonPath('meta.no_leidos', 2)
            ->assertJsonCount(2, 'data')
            ->json('data');
        $manual = collect($bandeja)->firstWhere('tipo', 'manual');
        $this->assertSame($this->carlos->nombreCompleto(), $manual['autor']);
        $this->assertNull(collect($bandeja)->firstWhere('tipo', 'stock_bajo')['autor']); // lo generó el sistema

        // El mismo número aparece en "Mis comedores".
        $this->getJson('/api/v1/comedores')->assertJsonPath('data.0.avisos_sin_leer', 2);

        $this->putJson("{$url}/{$manual['id']}/lectura")->assertNoContent();
        $this->getJson($url)->assertJsonPath('meta.no_leidos', 1)
            ->assertJsonPath('data.0.leido', false) // primero los no leídos
            ->assertJsonPath('data.1.leido', true);
        $this->putJson("{$url}/lectura")->assertNoContent();
        $this->getJson("{$url}?solo_no_leidos=1")->assertJsonCount(0, 'data');

        // Lo que Ana leyó sigue sin leer para Marta.
        $this->actingAs($this->marta, 'sanctum')->getJson($url)->assertJsonPath('meta.no_leidos', 1);
    }

    /** Solo lectura no envía avisos, y nadie ve avisos de otro comedor. */
    public function test_permisos_de_avisos(): void
    {
        $url = "/api/v1/comedores/{$this->comedor->id}/avisos";
        $this->actingAs($this->lucia, 'sanctum')
            ->postJson($url, ['titulo' => 'Hola', 'mensaje' => 'Prueba'])->assertForbidden();

        $otro = $this->crearComedor();
        $ajeno = Notificacion::forceCreate(['comedor_id' => $otro->id, 'tipo' => 'manual', 'titulo' => 'X', 'mensaje' => 'X']);
        $this->actingAs($this->ana, 'sanctum')
            ->putJson("{$url}/{$ajeno->id}/lectura")->assertNotFound();
    }
}
