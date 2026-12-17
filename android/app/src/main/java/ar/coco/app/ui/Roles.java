package ar.coco.app.ui;

import java.util.ArrayList;
import java.util.List;

/**
 * Nombres de los roles para mostrar, en el mismo orden y con las mismas
 * palabras que la web (CodigoRol::nombre() en Laravel). La API manda los
 * códigos (ADMIN, COCINA…); acá solo se traducen para la pantalla.
 */
final class Roles {

    private static final String[][] NOMBRES = {
            {"ADMIN", "Administrador"},
            {"MENU", "Planificador de menú"},
            {"COCINA", "Cocinero"},
            {"STOCK", "Encargado de stock"},
            {"GASTOS", "Encargado de gastos"},
            {"LECTURA", "Solo lectura"},
    };

    private Roles() {
    }

    /** Todos los roles como pares {código, nombre}, en el orden de la web (para listas desplegables). */
    static String[][] todos() {
        return NOMBRES.clone();
    }

    /** ["COCINA", "STOCK"] → "Cocinero, Encargado de stock". */
    static String nombres(List<String> codigos) {
        if (codigos == null || codigos.isEmpty()) return "";
        List<String> nombres = new ArrayList<>();
        for (String[] rol : NOMBRES) {
            if (codigos.contains(rol[0])) nombres.add(rol[1]);
        }
        return String.join(", ", nombres);
    }
}
