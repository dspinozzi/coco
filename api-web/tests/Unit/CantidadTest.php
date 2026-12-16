<?php

namespace Tests\Unit;

use App\Soporte\Cantidad;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Conversión de cantidades a milésimas (App\Soporte\Cantidad). */
class CantidadTest extends TestCase
{
    public function test_convierte_texto_a_milesimas_y_vuelta(): void
    {
        $this->assertSame(2500, Cantidad::aMilesimas('2.5'));
        $this->assertSame(2500, Cantidad::aMilesimas('2,5'));
        $this->assertSame(-125, Cantidad::aMilesimas('-0.125'));
        $this->assertSame(7000, Cantidad::aMilesimas('7'));
        $this->assertSame('7.200', Cantidad::aTexto(7200));
        $this->assertSame('-0.050', Cantidad::aTexto(-50));
        $this->assertSame('0.000', Cantidad::aTexto(0));
    }

    public function test_texto_para_mostrar(): void
    {
        $this->assertSame('2,5', Cantidad::paraMostrar('2.500'));
        $this->assertSame('3', Cantidad::paraMostrar('3.000'));
        $this->assertSame('0', Cantidad::paraMostrar('0.000'));
        $this->assertSame('-0,5', Cantidad::paraMostrar('-0.500'));
    }

    public function test_rechaza_texto_que_no_es_numero(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Cantidad::aMilesimas('dos kilos');
    }

    /** RN-04: cantidad × porciones ÷ rinde, exacta y con el redondeo de cada unidad. */
    public function test_escalar_a_las_porciones(): void
    {
        // 2 kg para 10 porciones → 25 porciones = 5 kg.
        $this->assertSame(5000, Cantidad::escalar(2000, 25, 10));
        // 1 kg para 3 porciones → 1 porción = 0,333 kg (milésima más cercana).
        $this->assertSame(333, Cantidad::escalar(1000, 1, 3));
        // 2 kg para 3 porciones → 1 porción = 0,667 kg (redondea para arriba desde ,5).
        $this->assertSame(667, Cantidad::escalar(2000, 1, 3));
        // Unidades enteras: 4 latas para 80 → 90 porciones = 4,5 → 5 latas.
        $this->assertSame(5000, Cantidad::escalar(4000, 90, 80, entera: true));
        // Exacto no se redondea de más: 4 latas para 80 → 160 porciones = 8.
        $this->assertSame(8000, Cantidad::escalar(4000, 160, 80, entera: true));
    }
}
