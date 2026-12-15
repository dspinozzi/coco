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
}
