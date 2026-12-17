package ar.coco.app.ui;

import android.content.Intent;

import androidx.appcompat.app.AppCompatActivity;

import com.google.android.material.bottomnavigation.BottomNavigationView;

import ar.coco.app.R;

/**
 * Barra de navegación de abajo (layout/navegacion.xml), compartida por las
 * tres pantallas principales: Hoy, Semana y Stock.
 *
 * Decisión: cada pestaña es una Activity propia (como el resto de la app) y
 * al cambiar de pestaña se reemplaza la pantalla en lugar de apilarla. Así
 * el botón "atrás" del celular sale de la app en vez de recorrer pestañas
 * ya visitadas, que confunde a quien no usa mucho el celular.
 */
final class Navegacion {

    private Navegacion() {
    }

    /**
     * Marca la pestaña actual y atiende los toques en las demás.
     *
     * @param actual id del ítem de esta pantalla (R.id.navHoy, navSemana o navStock).
     */
    static void preparar(AppCompatActivity pantalla, int actual) {
        // CU-32: la primera vez que se entra a una pantalla principal se pide
        // permiso para las notificaciones (si el servidor tiene push).
        ar.coco.app.util.Push.pedirPermisoSiHaceFalta(pantalla);
        BottomNavigationView barra = pantalla.findViewById(R.id.navegacion);
        barra.setSelectedItemId(actual);
        barra.setOnItemSelectedListener(item -> {
            int id = item.getItemId();
            if (id == actual) return true;

            Class<?> destino;
            if (id == R.id.navHoy) destino = HoyActivity.class;
            else if (id == R.id.navSemana) destino = SemanaActivity.class;
            else destino = StockActivity.class;

            Intent intent = new Intent(pantalla, destino);
            intent.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK
                    | Intent.FLAG_ACTIVITY_NO_ANIMATION);
            pantalla.startActivity(intent);
            return true;
        });
    }

    /** Primera pantalla al elegir comedor: quien cocina o planifica arranca en Hoy; el resto, en Stock. */
    static Class<?> pantallaInicial(ar.coco.app.util.Preferencias preferencias) {
        return preferencias.tieneAlgunRol("COCINA", "MENU") ? HoyActivity.class : StockActivity.class;
    }
}
