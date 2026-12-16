<?php

namespace Tests\Feature\Menus;

use App\Models\CategoriaProducto;
use App\Models\MenuProgramado;
use App\Models\Receta;
use App\Models\UnidadMedida;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/**
 * Pantallas W-07 (recetas), W-08 (programar), W-09 (calendario) y W-10
 * (quitar de varios días) desde la web, de punta a punta.
 */
class MenusWebTest extends TestCase
{
    public function test_receta_programacion_calendario_y_quitar_desde_la_web(): void
    {
        $this->travelTo(Carbon::parse('2027-03-16 10:00'));
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario);
        $base = "/comedores/{$comedor->id}";

        $lentejas = $comedor->productos()->forceCreate([
            'comedor_id' => $comedor->id, 'nombre' => 'Lentejas', 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_actual' => '10', 'stock_minimo' => '0',
        ]);

        // W-07: el buscador de ingredientes recibe id y unidad.
        $this->getJson("{$base}/stock/sugerencias?buscar=len")->assertOk()
            ->assertJsonPath('0.id', $lentejas->id)->assertJsonPath('0.unidad', 'kg');

        $this->get("{$base}/recetas/nueva")->assertOk()->assertSee('Agregar ingrediente');
        $this->post("{$base}/recetas", [
            'nombre' => 'Guiso de lentejas', 'porciones_base' => 80,
            'ingredientes' => [
                ['producto_id' => $lentejas->id, 'etiqueta' => 'Lentejas', 'unidad' => 'kg', 'cantidad' => '5'],
                ['producto_id' => '', 'etiqueta' => '', 'unidad' => '', 'cantidad' => ''], // fila vacía: se ignora
            ],
        ])->assertRedirect()->assertSessionHas('estado', 'La receta Guiso de lentejas fue guardada.');
        $receta = Receta::firstOrFail();
        $this->get("{$base}/recetas")->assertOk()->assertSee('Guiso de lentejas');
        $this->get("{$base}/recetas/{$receta->id}")->assertOk()->assertSee('5 kg');

        // W-08: vista previa sin guardar, después programar.
        $datos = [
            'receta_id' => $receta->id, 'turno_id' => $comedor->turnos()->where('nombre', 'Almuerzo')->value('id'),
            'porciones_estimadas' => 80, 'fecha_desde' => '2027-03-22', 'fecha_hasta' => '2027-03-31',
            'dias_semana' => ['lun', 'mie'],
        ];
        $this->post("{$base}/menus/programar", $datos + ['accion' => 'simular'])->assertOk()
            ->assertSee('Se van a programar')->assertSee('4 días', false)->assertSee('20 kg');
        $this->assertSame(0, MenuProgramado::count());

        $this->post("{$base}/menus/programar", $datos + ['accion' => 'guardar'])
            ->assertRedirect("{$base}/menus?mes=2027-03")->assertSessionHas('estado', 'Se programaron 4 días.');

        // W-09: el calendario del mes muestra los menús.
        $this->get("{$base}/menus?mes=2027-03")->assertOk()->assertSee('Marzo 2027')->assertSee('Guiso de lentejas');
        $menu = MenuProgramado::orderBy('fecha')->firstOrFail();
        $this->get("{$base}/menus/{$menu->id}")->assertOk()->assertSee('Quitar de varios días');

        // W-10: vista previa, cantidad equivocada, quitar y deshacer.
        $this->get("{$base}/menus/{$menu->id}/quitar?alcance=toda_la_carga")->assertOk()->assertSee('Para confirmar, escribí 4');
        $this->from("{$base}/menus/{$menu->id}/quitar")
            ->post("{$base}/menus/{$menu->id}/quitar", ['alcance' => 'toda_la_carga', 'cantidad_confirmada' => 3])
            ->assertSessionHasErrors('cantidad_confirmada');
        $respuesta = $this->post("{$base}/menus/{$menu->id}/quitar", ['alcance' => 'toda_la_carga', 'cantidad_confirmada' => 4])
            ->assertSessionHas('estado', 'Se quitaron 4 menús.');
        $lote = $respuesta->getSession()->get('lote_deshacer');
        $this->assertSame(0, MenuProgramado::vigentes()->count());

        $this->post("{$base}/menus/deshacer/{$lote}")->assertSessionHas('estado', 'Se volvieron a programar 4 menús.');
        $this->assertSame(4, MenuProgramado::vigentes()->count());
    }

    /** Si se escribe el nombre exacto sin tocar la lista, igual se reconoce el producto. */
    public function test_ingrediente_escrito_sin_elegir_de_la_lista(): void
    {
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario);
        $cebolla = $comedor->productos()->forceCreate([
            'comedor_id' => $comedor->id, 'nombre' => 'Cebolla', 'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'), 'stock_minimo' => '0',
        ]);

        $this->post("/comedores/{$comedor->id}/recetas", [
            'nombre' => 'Tarta', 'porciones_base' => 10,
            'ingredientes' => [
                ['producto_id' => '', 'etiqueta' => 'cebolla', 'cantidad' => '1'],
                ['producto_id' => '', 'etiqueta' => 'zapallo', 'cantidad' => '2'],
            ],
        ])->assertSessionHasErrors(['ingredientes.1.producto_id'])
            ->assertSessionDoesntHaveErrors(['ingredientes.0.producto_id']);

        $this->post("/comedores/{$comedor->id}/recetas", [
            'nombre' => 'Tarta', 'porciones_base' => 10,
            'ingredientes' => [['producto_id' => '', 'etiqueta' => 'Cebolla', 'cantidad' => '1']],
        ])->assertRedirect();
        $this->assertSame($cebolla->id, Receta::firstOrFail()->ingredientes->first()->producto_id);
    }
}
