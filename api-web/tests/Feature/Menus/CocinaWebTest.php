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
            ->assertRedirect()->assertSessionHas('estado', 'Menú confirmado. Se descontó el stock.');
        // Doble envío: no descuenta de nuevo.
        $this->post("{$base}/menus/{$menu->id}/confirmar", ['reales' => [$arroz->id => '3,5'], 'accion' => 'confirmar'] + $pedido)
            ->assertSessionHas('estado', 'Ese menú ya estaba confirmado.');

        $this->assertSame('6.500', $arroz->refresh()->stock_actual);
        $this->assertSame(EstadoMenu::Confirmado, $menu->refresh()->estado);
        $this->get("{$base}/hoy")->assertOk()->assertSee('Confirmado por '.$ana->nombre);
    }
}
