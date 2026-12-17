package ar.coco.app.util;

import java.math.BigDecimal;

/**
 * Ayudas para mostrar datos como se acostumbra en Argentina.
 *
 * La API manda las cantidades como texto con punto ("2.500"). Para mostrar se
 * usa BigDecimal, que representa decimales exactos (a diferencia de double).
 * La app NO calcula stock: solo cambia el formato.
 */
public final class Formato {

    private Formato() {
    }

    /** "2.500" → "2,5"; "3.000" → "3"; "-0.500" → "-0,5". */
    public static String cantidad(String valor) {
        if (valor == null) return "";
        BigDecimal numero = new BigDecimal(valor).stripTrailingZeros();
        if (numero.scale() < 0) numero = numero.setScale(0);
        return numero.toPlainString().replace('.', ',');
    }

    /** "2.500" y "kg" → "2,5 kg". */
    public static String cantidad(String valor, String unidad) {
        return cantidad(valor) + " " + unidad;
    }

    /** "2027-04-02" → "02/04/2027". */
    public static String fecha(String iso) {
        if (iso == null || iso.length() < 10) return "";
        return iso.substring(8, 10) + "/" + iso.substring(5, 7) + "/" + iso.substring(0, 4);
    }

    /** "2026-12-16T13:40:00-03:00" → "16/12 13:40". */
    public static String fechaHora(String iso) {
        if (iso == null || iso.length() < 16) return "";
        return iso.substring(8, 10) + "/" + iso.substring(5, 7) + " " + iso.substring(11, 16);
    }

    /**
     * Dinero para mostrar: "18500.50" → "$ 18.500,50"; "20000.00" → "$ 20.000".
     * Solo cambia el formato: las cuentas de dinero las hace el servidor.
     */
    public static String dinero(String valor) {
        if (valor == null) return "";
        BigDecimal numero = new BigDecimal(valor).setScale(2, java.math.RoundingMode.HALF_UP);
        java.text.DecimalFormatSymbols simbolos = new java.text.DecimalFormatSymbols(java.util.Locale.ROOT);
        simbolos.setGroupingSeparator('.');
        simbolos.setDecimalSeparator(',');
        String patron = numero.remainder(BigDecimal.ONE).signum() == 0 ? "#,##0" : "#,##0.00";
        return "$ " + new java.text.DecimalFormat(patron, simbolos).format(numero);
    }

    /** Convierte lo que escribió la persona ("2,5") al formato de la API ("2.5"). */
    public static String paraApi(String escrito) {
        return escrito == null ? null : escrito.trim().replace(',', '.');
    }

    public static String nombreDeMovimiento(String tipo) {
        switch (tipo) {
            case "inicial": return "Stock inicial";
            case "compra": return "Compra";
            case "donacion": return "Donación";
            case "consumo": return "Consumo";
            case "ajuste": return "Ajuste";
            case "merma": return "Merma";
            default: return tipo;
        }
    }
}
