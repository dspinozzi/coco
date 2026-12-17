<?php

namespace Tests\Feature\Gastos;

use App\Enums\CodigoRol;
use App\Models\Gasto;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** W-12 y W-13: gastos del mes, carga, corrección, categorías y CSV desde la web. */
class GastosWebTest extends TestCase
{
    public function test_cargar_ver_corregir_y_borrar_desde_la_web(): void
    {
        $this->travelTo(Carbon::parse('2027-03-16 10:00'));
        Storage::fake('local');
        $comedor = $this->crearComedor();
        $ana = $comedor->propietario;
        $this->actingAs($ana);
        $base = "/comedores/{$comedor->id}";
        $alimentos = $comedor->categoriasGasto()->where('nombre', 'Alimentos')->value('id');

        $this->get($base)->assertOk()->assertSee('Este mes: $ 0,00 gastados');
        $this->get("{$base}/gastos")->assertOk()->assertSee('Marzo 2027')->assertSee('Todavía no hay registros');
        $this->get("{$base}/gastos/nuevo")->assertOk()->assertSee('Cargar gasto')->assertSee('Alimentos');
        $this->get("{$base}/gastos/nuevo?tipo=donacion")->assertOk()->assertSee('Cargar donación')->assertSee('La mercadería donada se carga en');

        // El monto se escribe como en Argentina: "18.500,50".
        $this->post("{$base}/gastos", ['tipo' => 'gasto', 'fecha' => '2027-03-16', 'monto' => '18.500,50', 'categoria_id' => $alimentos,
            'descripcion' => 'Verdulería', 'foto_comprobante' => UploadedFile::fake()->image('ticket.jpg')])
            ->assertRedirect("{$base}/gastos?mes=2027-03")
            ->assertSessionHas('estado', 'Gasto guardado. En marzo llevan gastados $ 18.500,50.');
        $this->post("{$base}/gastos", ['tipo' => 'donacion', 'fecha' => '2027-03-10', 'monto' => '100.000', 'donante' => 'Parroquia'])
            ->assertSessionHas('estado', 'Donación guardada. Gracias a Parroquia.');
        // Monto mal escrito: vuelve al formulario con el error.
        $this->from("{$base}/gastos/nuevo")->post("{$base}/gastos", ['tipo' => 'gasto', 'fecha' => '2027-03-16', 'monto' => 'mucho', 'categoria_id' => $alimentos])
            ->assertRedirect("{$base}/gastos/nuevo")->assertSessionHasErrors('monto');

        $this->get("{$base}/gastos?mes=2027-03")->assertOk()
            ->assertSee('$ 18.500,50')->assertSee('$ 100.000,00')->assertSee('Ver ticket')->assertSee('Parroquia');
        $this->get("{$base}/gastos?mes=2027-02")->assertOk()->assertSee('Febrero 2027')->assertSee('Todavía no hay registros');

        $gasto = Gasto::where('tipo', 'gasto')->firstOrFail();
        $this->get("{$base}/gastos/{$gasto->id}/editar")->assertOk()->assertSee('value="18500,50"', false);
        $this->patch("{$base}/gastos/{$gasto->id}", ['monto' => '20000'])->assertSessionHas('estado', 'Cambios guardados.');
        $this->assertSame('20000.00', (string) $gasto->refresh()->monto);
        $this->get("{$base}/gastos/{$gasto->id}/comprobante")->assertOk();

        $this->get("{$base}/gastos/exportar?mes=2027-03")->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8');

        $this->delete("{$base}/gastos/{$gasto->id}")->assertSessionHas('estado', 'Registro borrado.');
        $this->assertSame(1, Gasto::count());
    }

    public function test_categorias_y_permisos_en_la_web(): void
    {
        $comedor = $this->crearComedor();
        $base = "/comedores/{$comedor->id}";
        $gastos = $this->sumarAlComedor($comedor, [CodigoRol::Gastos]);
        $lectura = $this->sumarAlComedor($comedor, [CodigoRol::Lectura]);

        // Solo lectura no ve Gastos (ni en el menú).
        $this->actingAs($lectura)->get("{$base}/gastos")->assertForbidden();
        $this->get($base)->assertDontSee('>Gastos</a>', false);
        // GASTOS carga pero no edita categorías.
        $this->actingAs($gastos)->get("{$base}/gastos")->assertOk()->assertDontSee('>Categorías</a>', false);
        $this->get("{$base}/gastos/categorias")->assertForbidden();

        $this->actingAs($comedor->propietario)->get("{$base}/gastos/categorias")->assertOk()->assertSee('Gas y servicios');
        $this->post("{$base}/gastos/categorias", ['nombre' => 'Mantenimiento'])->assertSessionHas('estado', 'Categorías actualizadas.');
        $id = $comedor->categoriasGasto()->where('nombre', 'Mantenimiento')->value('id');
        // Sin la casilla "activo", queda desactivada.
        $this->patch("{$base}/gastos/categorias/{$id}", ['nombre' => 'Arreglos'])->assertSessionHas('estado');
        $this->assertDatabaseHas('categorias_gasto', ['id' => $id, 'nombre' => 'Arreglos', 'activo' => false]);
        $this->get("{$base}/gastos/nuevo")->assertDontSee('Arreglos');
    }
}
