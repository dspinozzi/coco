package ar.coco.app.ui;

import android.content.res.ColorStateList;
import android.view.View;

import androidx.core.content.ContextCompat;

import ar.coco.app.R;

/**
 * Pinta el circulito de color del stock (RNF-03: no depender solo del color,
 * por eso al lado siempre va la cantidad escrita):
 *  - verde: normal;  - amarillo: por debajo del mínimo;  - rojo: sin stock.
 * El "indicador" lo calcula el servidor; la app solo elige el color.
 */
final class Semaforo {

    private Semaforo() {
    }

    static void pintar(View circulo, String indicador) {
        int color;
        // El stock usa normal/bajo/sin_stock y el menú del día verde/amarillo/rojo.
        if ("sin_stock".equals(indicador) || "rojo".equals(indicador)) {
            color = R.color.semaforo_sin_stock;
        } else if ("bajo".equals(indicador) || "amarillo".equals(indicador)) {
            color = R.color.semaforo_bajo;
        } else {
            color = R.color.semaforo_normal;
        }
        circulo.setBackgroundTintList(ColorStateList.valueOf(ContextCompat.getColor(circulo.getContext(), color)));
    }
}
