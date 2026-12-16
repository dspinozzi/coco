package ar.coco.app.ui;

import android.content.Intent;
import android.view.MenuItem;
import android.view.View;
import android.view.ViewGroup;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;

import com.google.android.material.appbar.MaterialToolbar;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.util.Preferencias;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Lo que comparten todas las pantallas en la barra superior: el título, la
 * flecha para volver y el menú de los tres puntitos (cambiar de comedor,
 * acerca de, salir). Se junta acá para no repetirlo en cada pantalla.
 */
final class Barra {

    private Barra() {
    }

    /**
     * Usa la barra del layout (barra.xml) como barra de la pantalla.
     *
     * @param conFlecha true en las pantallas "de detalle", que muestran la
     *                  flecha ← para volver a la anterior.
     */
    static void preparar(AppCompatActivity pantalla, String titulo, boolean conFlecha) {
        MaterialToolbar barra = pantalla.findViewById(R.id.barra);
        pintarZonaDelSistema(pantalla, barra);
        pantalla.setSupportActionBar(barra);
        if (pantalla.getSupportActionBar() != null) {
            pantalla.getSupportActionBar().setTitle(titulo);
            pantalla.getSupportActionBar().setDisplayHomeAsUpEnabled(conFlecha);
        }
    }

    /**
     * Desde Android 15 las apps se dibujan "de borde a borde": la zona de la
     * hora y la batería (arriba) y la de los botones de navegación (abajo)
     * quedan encima de la pantalla de la app. Acá se acomoda eso:
     *  - la barra azul se estira hacia arriba para ocupar también la zona de
     *    la hora, y su contenido baja lo necesario (relleno superior);
     *  - el resto de la pantalla deja lugar abajo para los botones del sistema
     *    y para el teclado;
     *  - los íconos de arriba se ponen blancos, para que se vean sobre el azul.
     * Los "insets" son esas medidas que informa el sistema.
     */
    private static void pintarZonaDelSistema(AppCompatActivity pantalla, View barra) {
        View raiz = ((ViewGroup) pantalla.findViewById(android.R.id.content)).getChildAt(0);
        raiz.setFitsSystemWindows(false); // las medidas las maneja este método
        final int alturaBase = barra.getLayoutParams().height;

        ViewCompat.setOnApplyWindowInsetsListener(raiz, (vista, insets) -> {
            Insets borde = insets.getInsets(WindowInsetsCompat.Type.systemBars() | WindowInsetsCompat.Type.ime());
            vista.setPadding(borde.left, 0, borde.right, borde.bottom);

            ViewGroup.LayoutParams medidas = barra.getLayoutParams();
            medidas.height = alturaBase + borde.top;
            barra.setLayoutParams(medidas);
            barra.setPadding(barra.getPaddingLeft(), borde.top, barra.getPaddingRight(), 0);
            return WindowInsetsCompat.CONSUMED;
        });

        WindowCompat.getInsetsController(pantalla.getWindow(), pantalla.getWindow().getDecorView())
                .setAppearanceLightStatusBars(false);
    }

    /** Pone el nombre del comedor elegido como subtítulo (para saber "dónde estoy"). */
    static void conComedor(AppCompatActivity pantalla) {
        if (pantalla.getSupportActionBar() != null) {
            pantalla.getSupportActionBar().setSubtitle(new Preferencias(pantalla).comedorNombre());
        }
    }

    /** Atiende las opciones comunes. Devuelve true si la opción era una de ellas. */
    static boolean alElegirDelMenu(AppCompatActivity pantalla, MenuItem opcion) {
        int id = opcion.getItemId();
        if (id == android.R.id.home) {
            pantalla.finish(); // flecha ←
            return true;
        }
        if (id == R.id.menuCambiarComedor) {
            pantalla.startActivity(new Intent(pantalla, ComedoresActivity.class));
            return true;
        }
        if (id == R.id.menuAcercaDe) {
            new AlertDialog.Builder(pantalla)
                    .setTitle(R.string.acerca_de)
                    .setMessage(R.string.acerca_de_texto)
                    .setPositiveButton(android.R.string.ok, null)
                    .show();
            return true;
        }
        if (id == R.id.menuSalir) {
            salir(pantalla);
            return true;
        }
        return false;
    }

    /**
     * Cierra la sesión: avisa al servidor para que anule el token (DELETE
     * /sesiones/actual) y lo borra del celular. No espera la respuesta: aunque
     * no haya conexión, en el celular la sesión se cierra igual.
     */
    private static void salir(AppCompatActivity pantalla) {
        ClienteApi.crear(pantalla).cerrarSesion().enqueue(new Callback<Void>() {
            @Override
            public void onResponse(Call<Void> llamada, Response<Void> respuesta) {
            }

            @Override
            public void onFailure(Call<Void> llamada, Throwable problema) {
            }
        });
        // El cliente ya leyó el token al crearse (ver ClienteApi): ahora se puede borrar.
        new Preferencias(pantalla).cerrarSesion();

        Intent ingreso = new Intent(pantalla, IngresoActivity.class);
        ingreso.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        pantalla.startActivity(ingreso);
    }
}
