package ar.coco.app.ui;

import android.content.Intent;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.appcompat.app.AlertDialog;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowCompat;
import androidx.core.view.WindowInsetsCompat;

import com.google.android.material.appbar.MaterialToolbar;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Aviso;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.util.Preferencias;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Lo que comparten todas las pantallas en la barra superior: el título, la
 * flecha para volver, la campana de avisos y el menú de los tres puntitos
 * (cambiar de comedor, acerca de, salir). Se junta acá para no repetirlo en cada pantalla.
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

    /**
     * Prepara la campana de avisos (CU-23) del menú ya inflado: la hace
     * tocable y pide al servidor cuántos avisos sin leer hay para mostrar el
     * número. Se llama desde onCreateOptionsMenu de las pantallas principales;
     * como cada una llama a invalidateOptionsMenu() en onResume, el número se
     * actualiza al volver de la bandeja.
     *
     * Si no hay conexión, la campana queda sin número y no se muestra ningún
     * error: no es lo importante de la pantalla.
     */
    static void campana(AppCompatActivity pantalla, Menu menu) {
        // "Cargar gasto o donación" (M-13): solo para quien tiene ADMIN o GASTOS.
        MenuItem gasto = menu.findItem(R.id.menuCargarGasto);
        if (gasto != null) gasto.setVisible(new Preferencias(pantalla).tieneAlgunRol("ADMIN", "GASTOS"));

        MenuItem item = menu.findItem(R.id.menuAvisos);
        if (item == null || item.getActionView() == null) return;
        View vista = item.getActionView();
        TextView contador = vista.findViewById(R.id.contador);
        vista.setOnClickListener(v -> pantalla.startActivity(new Intent(pantalla, AvisosActivity.class)));
        vista.setContentDescription(pantalla.getString(R.string.avisos));

        Preferencias preferencias = new Preferencias(pantalla);
        if (!preferencias.hayComedor()) return;
        // solo_no_leidos=1: la página viene casi vacía; lo que interesa es meta.no_leidos.
        ClienteApi.crear(pantalla).avisos(preferencias.comedorId(), 1, 1)
                .enqueue(new Respuesta<Lista<Aviso>>(pantalla) {
                    @Override
                    protected void exito(Lista<Aviso> lista) {
                        int cantidad = lista.meta == null ? 0 : lista.meta.no_leidos;
                        contador.setVisibility(cantidad > 0 ? View.VISIBLE : View.GONE);
                        contador.setText(cantidad > 99 ? "99+" : String.valueOf(cantidad));
                        vista.setContentDescription(cantidad > 0
                                ? pantalla.getString(R.string.avisos_sin_leer, cantidad)
                                : pantalla.getString(R.string.avisos));
                    }

                    @Override
                    protected void error(ErrorApi error) {
                        // En silencio: ver arriba.
                    }
                });
    }

    /** Atiende las opciones comunes. Devuelve true si la opción era una de ellas. */
    static boolean alElegirDelMenu(AppCompatActivity pantalla, MenuItem opcion) {
        int id = opcion.getItemId();
        if (id == android.R.id.home) {
            pantalla.finish(); // flecha ←
            return true;
        }
        if (id == R.id.menuAvisos) {
            pantalla.startActivity(new Intent(pantalla, AvisosActivity.class));
            return true;
        }
        if (id == R.id.menuPostits) {
            pantalla.startActivity(new Intent(pantalla, PostitsActivity.class));
            return true;
        }
        if (id == R.id.menuCargarGasto) {
            pantalla.startActivity(new Intent(pantalla, GastoActivity.class));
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
