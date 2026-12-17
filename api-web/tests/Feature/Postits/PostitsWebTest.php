<?php

namespace Tests\Feature\Postits;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\MenuProgramado;
use App\Models\Postit;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Servicios\ServicioRecetas;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Tablero de post-its en la web (CU-26) y la nota al equipo de CU-06 FA1. */
class PostitsWebTest extends TestCase
{
    public function test_pegar_ver_y_sacar_desde_la_web(): void
    {
        $this->travelTo(Carbon::parse('2027-03-16 10:00'));
        $comedor = $this->crearComedor();
        $lucia = $this->sumarAlComedor($comedor, [CodigoRol::Cocina]);
        $base = "/comedores/{$comedor->id}";
        $this->actingAs($lucia);

        $this->get("{$base}/postits")->assertOk()->assertSee('No hay post-its pegados')->assertSee('Pegar');
        $this->post("{$base}/postits", ['texto' => "<script>alert('x')</script>", 'color' => 'rosa', 'rol_destino' => '', 'vence_el' => ''])
            ->assertRedirect("{$base}/postits")->assertSessionHas('estado', 'Post-it pegado en el tablero.');

        // CP-SEG: el texto se ve tal cual, escapado, sin ejecutarse.
        $this->get("{$base}/postits")->assertOk()
            ->assertSee('&lt;script&gt;', false)
            ->assertDontSee("<script>alert('x')</script>", false)
            ->assertSee('Sacar del tablero');
        $this->get($base)->assertOk()->assertSee('Ver el tablero');

        $postit = Postit::first();
        $this->delete("{$base}/postits/{$postit->id}")->assertSessionHas('estado', 'Post-it sacado del tablero.');
        $this->assertNotNull($postit->fresh()->archivado_at);

        // "Mostrar hasta" en el pasado: vuelve con el error debajo del campo.
        $this->from("{$base}/postits")->post("{$base}/postits", ['texto' => 'Hola', 'vence_el' => '2027-03-01'])
            ->assertRedirect("{$base}/postits")->assertSessionHasErrors('vence_el');
    }

    public function test_solo_lectura_no_ve_el_formulario_y_texto_precargado(): void
    {
        $comedor = $this->crearComedor();
        $jorge = $this->sumarAlComedor($comedor, [CodigoRol::Lectura]);
        $base = "/comedores/{$comedor->id}";

        $this->actingAs($jorge);
        $this->get("{$base}/postits")->assertOk()->assertDontSee('Nuevo post-it');
        $this->post("{$base}/postits", ['texto' => 'Hola'])->assertForbidden();

        // CU-06 FA1: llega con el texto de la nota precargado.
        $this->actingAs($comedor->propietario);
        $this->get("{$base}/postits?texto=".urlencode('Almuerzo: no se cocinó'))->assertOk()->assertSee('Almuerzo: no se cocinó');
    }

    /** CU-06 FA1: después de "No se cocina", la web ofrece dejar una nota con el texto armado. */
    public function test_nota_al_equipo_despues_de_no_se_cocina(): void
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
        $receta = app(ServicioRecetas::class)->crear($comedor, $ana, ['nombre' => 'Guiso', 'porciones_base' => 50,
            'ingredientes' => [['producto_id' => $arroz->id, 'cantidad' => '4']]]);
        $almuerzo = $comedor->turnos()->where('nombre', 'Almuerzo')->value('id');
        $this->post("{$base}/hoy/cocinar", ['receta_id' => $receta->id, 'turno_id' => $almuerzo, 'porciones' => 50]);
        $menu = MenuProgramado::firstOrFail();

        $this->post("{$base}/menus/{$menu->id}/no-realizado", ['motivo' => 'Corte de gas'])
            ->assertSessionHas('nota_equipo', 'Almuerzo del 16/03: no se cocinó Guiso. Motivo: Corte de gas');
        $this->withSession(['estado' => 'x', 'nota_equipo' => 'Almuerzo del 16/03: no se cocinó Guiso.'])
            ->get("{$base}/hoy")->assertSee('¿Querés dejar una nota al equipo?');
    }
}
