<?php

namespace Tests\Feature\Stock;

use App\Enums\CodigoRol;
use App\Models\CategoriaProducto;
use App\Models\Comedor;
use App\Models\MovimientoStock;
use App\Models\Producto;
use App\Models\UnidadMedida;
use App\Models\Usuario;
use Tests\TestCase;

/**
 * Movimientos de stock e historial (CU-20, CU-21, RN-18, RN-19).
 * Casos de prueba: CP-STK-05, CP-STK-07 y CP-STK-08.
 */
class MovimientosTest extends TestCase
{
    private Comedor $comedor;

    private Usuario $carlos;

    protected function setUp(): void
    {
        parent::setUp();
        $this->comedor = $this->crearComedor();
        $this->carlos = $this->sumarAlComedor($this->comedor, [CodigoRol::Stock]);
        $this->actingAs($this->carlos, 'sanctum');
    }

    private function producto(string $nombre, string $unidad, string $inicial = '0'): int
    {
        return $this->postJson("/api/v1/comedores/{$this->comedor->id}/productos", [
            'nombre' => $nombre,
            'categoria_id' => CategoriaProducto::value('id'),
            'unidad_medida_id' => UnidadMedida::where('codigo', $unidad)->value('id'),
            'stock_minimo' => '0',
            'stock_inicial' => $inicial,
        ])->assertCreated()->json('id');
    }

    private function mover(int $producto, array $datos)
    {
        return $this->postJson("/api/v1/comedores/{$this->comedor->id}/productos/{$producto}/movimientos", $datos);
    }

    /** CP-STK-05: con varios ingresos se guarda el vencimiento más próximo. */
    public function test_vencimiento_mas_proximo(): void
    {
        $leche = $this->producto('Leche entera', 'l');

        $this->mover($leche, ['tipo' => 'compra', 'cantidad' => '20', 'fecha_vencimiento' => '2027-04-10'])
            ->assertCreated()->assertJsonPath('saldo_resultante', '20.000');
        $this->assertSame('2027-04-10', Producto::find($leche)->fecha_vencimiento->toDateString());

        $this->mover($leche, ['tipo' => 'donacion', 'cantidad' => '10', 'fecha_vencimiento' => '2027-04-02'])->assertCreated();
        $this->assertSame('2027-04-02', Producto::find($leche)->fecha_vencimiento->toDateString());

        $this->mover($leche, ['tipo' => 'compra', 'cantidad' => '5', 'fecha_vencimiento' => '2027-04-30'])->assertCreated();
        $producto = Producto::find($leche);
        $this->assertSame('35.000', $producto->stock_actual);
        $this->assertSame('2027-04-02', $producto->fecha_vencimiento->toDateString());

        // Si el stock llega a 0, la fecha se borra.
        $this->mover($leche, ['tipo' => 'merma', 'cantidad' => '35', 'observacion' => 'Se cortó la cadena de frío'])
            ->assertCreated()->assertJsonPath('cantidad', '-35.000')->assertJsonPath('saldo_resultante', '0.000');
        $this->assertNull(Producto::find($leche)->fecha_vencimiento);
    }

    /** CP-STK-07: observación obligatoria y el stock nunca queda negativo. */
    public function test_merma_y_ajuste(): void
    {
        $lentejas = $this->producto('Lentejas', 'kg', '3');

        $this->mover($lentejas, ['tipo' => 'merma', 'cantidad' => '1'])
            ->assertStatus(422)->assertJsonValidationErrors('observacion', 'errores');

        $this->mover($lentejas, ['tipo' => 'merma', 'cantidad' => '5', 'observacion' => 'Se mojaron'])
            ->assertStatus(422)
            ->assertJsonPath('codigo', 'stock_insuficiente')
            ->assertJsonPath('mensaje', 'Solo hay 3 kg. El stock no puede quedar negativo.');

        // Ajuste: se informa lo contado y el sistema calcula la diferencia.
        $this->mover($lentejas, ['tipo' => 'ajuste', 'cantidad_contada' => '2.5', 'observacion' => 'Conteo mensual'])
            ->assertCreated()
            ->assertJsonPath('tipo', 'ajuste')
            ->assertJsonPath('cantidad', '-0.500')
            ->assertJsonPath('saldo_resultante', '2.500');

        // Un ajuste también puede sumar.
        $this->mover($lentejas, ['tipo' => 'ajuste', 'cantidad_contada' => '4', 'observacion' => 'Apareció una bolsa'])
            ->assertCreated()->assertJsonPath('cantidad', '1.500');

        // Contar lo mismo que dice el sistema no genera movimiento.
        $this->mover($lentejas, ['tipo' => 'ajuste', 'cantidad_contada' => '4', 'observacion' => 'Conteo'])
            ->assertStatus(422)->assertJsonPath('codigo', 'sin_diferencia');

        $this->assertSame('4.000', Producto::find($lentejas)->stock_actual);
    }

    public function test_ingresos_invalidos(): void
    {
        $arroz = $this->producto('Arroz', 'kg');

        $this->mover($arroz, ['tipo' => 'compra', 'cantidad' => '0'])->assertStatus(422)->assertJsonValidationErrors('cantidad', 'errores');
        $this->mover($arroz, ['tipo' => 'compra', 'cantidad' => '-3'])->assertStatus(422);
        $this->mover($arroz, ['tipo' => 'compra'])->assertStatus(422);
        // "consumo" e "inicial" no se cargan a mano.
        $this->mover($arroz, ['tipo' => 'consumo', 'cantidad' => '1'])->assertStatus(422)->assertJsonValidationErrors('tipo', 'errores');
        $this->mover($arroz, ['tipo' => 'inicial', 'cantidad' => '1'])->assertStatus(422);

        $this->assertSame(0, MovimientoStock::count());
    }

    /** Las cuentas con decimales dan exacto (0,1 + 0,2 = 0,3). */
    public function test_decimales_sin_errores_de_redondeo(): void
    {
        $sal = $this->producto('Sal', 'kg');
        $this->mover($sal, ['tipo' => 'compra', 'cantidad' => '0.1']);
        $this->mover($sal, ['tipo' => 'compra', 'cantidad' => '0,2']);

        $this->assertSame('0.300', Producto::find($sal)->stock_actual);
        $this->mover($sal, ['tipo' => 'merma', 'cantidad' => '0.3', 'observacion' => 'Humedad'])
            ->assertCreated()->assertJsonPath('saldo_resultante', '0.000');
    }

    /** CP-STK-08: historial con saldo, del más nuevo al más viejo; los movimientos no se editan. */
    public function test_historial_inalterable(): void
    {
        $leche = $this->producto('Leche entera', 'l', '10');
        $this->mover($leche, ['tipo' => 'compra', 'cantidad' => '5']);
        $this->travel(1)->minutes();
        $this->mover($leche, ['tipo' => 'merma', 'cantidad' => '2', 'observacion' => 'Vencida']);
        $this->travel(1)->minutes();
        $this->mover($leche, ['tipo' => 'ajuste', 'cantidad_contada' => '12', 'observacion' => 'Conteo']);

        $url = "/api/v1/comedores/{$this->comedor->id}/productos/{$leche}/movimientos";
        $historial = $this->getJson($url)->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonPath('data.0.tipo', 'ajuste')
            ->assertJsonPath('data.0.saldo_resultante', '12.000')
            ->assertJsonPath('data.0.usuario', $this->carlos->nombreCompleto())
            ->assertJsonPath('data.3.tipo', 'inicial')
            ->json('data');

        // El saldo final coincide con la suma de todos los movimientos.
        $suma = array_sum(array_map(fn ($m) => (int) round((float) $m['cantidad'] * 1000), $historial));
        $this->assertSame(12000, $suma);

        // No hay rutas para modificar ni borrar movimientos: 405 (método no
        // permitido) sobre la lista y 404 sobre un movimiento suelto.
        $id = $historial[0]['id'];
        $this->putJson($url, ['cantidad' => '100'])->assertStatus(405);
        $this->deleteJson($url)->assertStatus(405);
        $this->deleteJson("{$url}/{$id}")->assertNotFound();

        // Y el modelo tampoco lo permite.
        $this->expectException(\LogicException::class);
        MovimientoStock::find($id)->update(['observacion' => 'cambiado']);
    }
}
