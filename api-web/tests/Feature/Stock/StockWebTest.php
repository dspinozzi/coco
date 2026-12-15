<?php

namespace Tests\Feature\Stock;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\Producto;
use App\Models\UnidadMedida;
use Tests\TestCase;

/** Pantalla W-06 (stock) desde la web. */
class StockWebTest extends TestCase
{
    public function test_alta_ingreso_e_historial_desde_la_web(): void
    {
        $comedor = $this->crearComedor();
        $this->actingAs($comedor->propietario);

        $this->get("/comedores/{$comedor->id}/stock")->assertOk()->assertSee('No hay productos');
        $this->get("/comedores/{$comedor->id}/stock/nuevo")->assertOk()->assertSee('Stock inicial');

        $this->post("/comedores/{$comedor->id}/stock", [
            'nombre' => 'Fideos tirabuzón',
            'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', 'kg')->value('id'),
            'stock_minimo' => '10',
            'stock_inicial' => '8',
        ])->assertRedirect();
        $producto = Producto::firstOrFail();

        $this->get("/comedores/{$comedor->id}/stock")->assertOk()->assertSee('Fideos tirabuzón')->assertSee('8 kg');

        $this->from("/comedores/{$comedor->id}/stock/{$producto->id}")
            ->post("/comedores/{$comedor->id}/stock/{$producto->id}/movimientos", [
                'tipo' => 'donacion', 'cantidad' => '15', 'observacion' => 'Donación de la parroquia',
            ])->assertSessionHas('estado', 'Stock de Fideos tirabuzón: 23 kg.');

        $this->get("/comedores/{$comedor->id}/stock/{$producto->id}")->assertOk()
            ->assertSee('Donación de la parroquia')->assertSee('+15 kg');

        // Error de negocio: vuelve al formulario con el mensaje.
        $this->from("/comedores/{$comedor->id}/stock/{$producto->id}")
            ->post("/comedores/{$comedor->id}/stock/{$producto->id}/movimientos", [
                'tipo' => 'merma', 'cantidad' => '100', 'observacion' => 'x',
            ])->assertSessionHasErrors(['cantidad' => 'Solo hay 23 kg. El stock no puede quedar negativo.']);

        $this->get("/comedores/{$comedor->id}/stock/{$producto->id}/editar")->assertOk()
            ->assertSee('No se puede cambiar: el producto ya tiene movimientos.');
    }

    public function test_lectura_ve_el_stock_pero_no_los_botones(): void
    {
        $comedor = $this->crearComedor();
        $lectura = $this->sumarAlComedor($comedor, [CodigoRol::Lectura]);

        $this->actingAs($lectura)->get("/comedores/{$comedor->id}/stock")->assertOk()->assertDontSee('Nuevo producto');
        $this->get("/comedores/{$comedor->id}/stock/nuevo")->assertForbidden();
    }
}
