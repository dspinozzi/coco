package ar.coco.app.ui;

import android.content.Intent;
import android.view.MenuItem;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;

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
        pantalla.setSupportActionBar(barra);
        if (pantalla.getSupportActionBar() != null) {
            pantalla.getSupportActionBar().setTitle(titulo);
            pantalla.getSupportActionBar().setDisplayHomeAsUpEnabled(conFlecha);
        }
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
