package ar.coco.app;

import static org.junit.Assert.assertEquals;

import org.junit.Test;

import ar.coco.app.util.Formato;

/**
 * Pruebas locales (corren en la PC, sin celular) de las ayudas de formato.
 * En Android Studio: clic derecho sobre este archivo → Run 'FormatoTest'.
 */
public class FormatoTest {

    @Test
    public void cantidadSinCerosDeMasYConComa() {
        assertEquals("2,5", Formato.cantidad("2.500"));
        assertEquals("3", Formato.cantidad("3.000"));
        assertEquals("-0,5", Formato.cantidad("-0.500"));
        assertEquals("1500", Formato.cantidad("1500.000"));
        assertEquals("2,5 kg", Formato.cantidad("2.500", "kg"));
    }

    @Test
    public void fechasComoSeLeenEnArgentina() {
        assertEquals("02/04/2027", Formato.fecha("2027-04-02"));
        assertEquals("16/12 13:40", Formato.fechaHora("2026-12-16T13:40:00-03:00"));
        assertEquals("", Formato.fecha(null));
    }

    @Test
    public void loEscritoPasaAlFormatoDeLaApi() {
        assertEquals("2.5", Formato.paraApi(" 2,5 "));
    }
}
