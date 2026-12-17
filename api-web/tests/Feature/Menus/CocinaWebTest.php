<?php

namespace Tests\Feature\Menus;

use App\Enums\EstadoMenu;
use App\Models\CategoriaProducto;
use App\Models\MenuProgramado;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Servicios\ServicioRecetas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Tests\TestCase;

/** W-11 Menú de hoy y confirmación desde la web (CU-03, CU-04). */
class CocinaWebTest extends TestCase
{
    public function test_menu_de_hoy_cocinar_sin_programar_y_confirmar_desde_la_web(): void
    {
        $this->travelTo(Carbon::parse('2027-03-16 12:00'));
        $comedor = $this->crearComedor();
        $ana = $comedor->propietario;
        $this->actingAs($ana);
        $base = "/comedores/{$comedor->id}";

        $arroz = Producto::forceCreate([
            'comedor_id' => $comedor->id, 'nombre' => 'Arroz', 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_actual' => '10', 'stock_minimo' => '0',
        ]);
        $receta = app(ServicioRecetas::class)->crear($comedor, $ana, ['nombre' => 'Arroz con pollo', 'porciones_base' => 50,
            'ingredientes' => [['producto_id' => $arroz->id, 'cantidad' => '4']]]);
        $almuerzo = $comedor->turnos()->where('nombre', 'Almuerzo')->value('id');

        $this->get("{$base}/hoy")->assertOk()->assertSee('No hay menú programado para hoy')->assertSee('Cocinar sin programar');

        // FA3: elegir receta y turno → va a la confirmación.
        $this->post("{$base}/hoy/cocinar", ['receta_id' => $receta->id, 'turno_id' => $almuerzo, 'porciones' => 50])->assertRedirect();
        $menu = MenuProgramado::firstOrFail();
        $this->get("{$base}/menus/{$menu->id}/confirmar")->assertOk()->assertSee('Porciones cocinadas');

        $clave = (string) Str::uuid();
        $pedido = ['clave_idempotencia' => $clave, 'porciones_reales' => 50,
            'reales' => [$arroz->id => '4'], 'teoricas_previas' => [$arroz->id => '4.000']];

        // Paso 3: con 75 porciones, la línea que no se tocó pasa a 6 kg.
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['porciones_reales' => 75, 'accion' => 'recalcular'] + $pedido)
            ->assertOk()->assertSee('value="6"', false);
        // Más que la receta: error en la línea.
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['reales' => [$arroz->id => '5'], 'accion' => 'resumen'] + $pedido)
            ->assertOk()->assertSee('Para usar más, aumentá las porciones');
        // Resumen y confirmación: 3,5 kg.
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['reales' => [$arroz->id => '3,5'], 'accion' => 'resumen'] + $pedido)
            ->assertOk()->assertSee('Se va a descontar del stock');
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['reales' => [$arroz->id => '3,5'], 'accion' => 'confirmar'] + $pedido)
            ->assertRedirect()->assertSessionHas('estado', 'Menú cocinado. Se descontó el stock.');
        // Doble envío: no descuenta de nuevo.
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['reales' => [$arroz->id => '3,5'], 'accion' => 'confirmar'] + $pedido)
            ->assertSessionHas('estado', 'Ese menú ya estaba cocinado y con el stock descontado.');

        $this->assertSame('6.500', $arroz->refresh()->stock_actual);
        $this->assertSame(EstadoMenu::Confirmado, $menu->refresh()->estado);
        $this->get("{$base}/hoy")->assertOk()->assertSee('Lo registró '.$ana->nombre);
    }

    /** RN-20 (17/12): "Usé otro", agregar un producto y guardar como receta nueva desde la web. */
    public function test_usar_otro_agregar_y_guardar_como_receta_desde_la_web(): void
    {
        $this->travelTo(Carbon::parse('2027-03-16 12:00'));
        $comedor = $this->crearComedor();
        $ana = $comedor->propietario;
        $this->actingAs($ana);
        $base = "/comedores/{$comedor->id}";

        $crear = fn ($nombre, $stock) => Producto::forceCreate([
            'comedor_id' => $comedor->id, 'nombre' => $nombre, 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_actual' => $stock, 'stock_minimo' => '0',
        ]);
        [$arroz, $pollo, $carne, $cebolla] = [$crear('Arroz', '10'), $crear('Pollo', '0'), $crear('Carne', '8'), $crear('Cebolla', '3')];
        $receta = app(ServicioRecetas::class)->crear($comedor, $ana, ['nombre' => 'Arroz con pollo', 'porciones_base' => 50,
            'ingredientes' => [['producto_id' => $arroz->id, 'cantidad' => '4'], ['producto_id' => $pollo->id, 'cantidad' => '6']]]);
        $almuerzo = $comedor->turnos()->where('nombre', 'Almuerzo')->value('id');
        $this->post("{$base}/hoy/cocinar", ['receta_id' => $receta->id, 'turno_id' => $almuerzo, 'porciones' => 50]);
        $menu = MenuProgramado::firstOrFail();
        $url = "{$base}/menus/{$menu->id}/confirmar";

        // La lista de "Usé otro" ofrece los productos que la receta no tiene.
        $this->get($url)->assertOk()->assertSee('Usé otro en lugar de Pollo')->assertSee('Carne (hay 8 kg)')
            ->assertDontSee('Arroz (hay');

        $pedido = ['clave_idempotencia' => (string) Str::uuid(), 'porciones_reales' => 50,
            'reales' => [$arroz->id => '4', $pollo->id => '6'], 'teoricas_previas' => [$arroz->id => '4.000', $pollo->id => '6.000'],
            'otros' => [$pollo->id => ['producto_id' => $carne->id, 'cantidad' => '5']],
            'agregados' => [['producto_id' => $cebolla->id, 'cantidad' => '1']]];

        // Un agregado sin cantidad: error en esa fila.
        $sinCantidad = $pedido;
        $sinCantidad['agregados'][0]['cantidad'] = '';
        $this->post($url, ['accion' => 'resumen'] + $sinCantidad)->assertOk()->assertSee('Escribí cuánto se usó de Cebolla');

        // Resumen: el pollo pasa a 0 solo (se reemplazó todo) y se propone el nombre.
        $this->post($url, ['accion' => 'resumen'] + $pedido)->assertOk()
            ->assertSee('Se va a descontar del stock')->assertSee('(en lugar de Pollo)')->assertSee('(agregado)')
            ->assertSee('value="Arroz con carne"', false);

        // Nombre repetido: vuelve al resumen con el error y no confirma.
        $this->post($url, ['accion' => 'confirmar', 'guardar_receta' => '1', 'nombre_receta' => 'Arroz con pollo', 'reales' => [$arroz->id => '4', $pollo->id => '0']] + $pedido)
            ->assertOk()->assertSee('Ya existe una receta con ese nombre');
        $this->assertSame(EstadoMenu::Programado, $menu->refresh()->estado);

        $this->post($url, ['accion' => 'confirmar', 'guardar_receta' => '1', 'nombre_receta' => 'Arroz con carne', 'reales' => [$arroz->id => '4', $pollo->id => '0']] + $pedido)
            ->assertRedirect()->assertSessionHas('estado', 'Menú cocinado. Se descontó el stock. Se guardó la receta "Arroz con carne".');

        $this->assertSame(['6.000', '0.000', '3.000', '2.000'],
            [$arroz->refresh()->stock_actual, $pollo->refresh()->stock_actual, $carne->refresh()->stock_actual, $cebolla->refresh()->stock_actual]);
        $this->get("{$base}/hoy")->assertOk()->assertSee('(en lugar de Pollo)')->assertSee('(agregado)');
    }
}
