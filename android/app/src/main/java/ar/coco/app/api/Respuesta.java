package ar.coco.app.api;

import android.app.Activity;
import android.content.Intent;
import android.widget.Toast;

import com.google.gson.Gson;

import java.io.IOException;

import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.ui.IngresoActivity;
import ar.coco.app.util.Preferencias;
import okhttp3.ResponseBody;
import retrofit2.Call;
import retrofit2.Callback;
import retrofit2.Response;

/**
 * Manejo común de las respuestas de la API, para no repetirlo en cada pantalla.
 *
 * Retrofit avisa con dos métodos: onResponse (llegó una respuesta, buena o
 * de error) y onFailure (no hubo respuesta: sin wifi, servidor apagado…).
 * Esta clase los traduce a dos más simples:
 *  - exito(datos): todo bien (código 2xx).
 *  - error(error): algo salió mal, con el mensaje en español para mostrar.
 *
 * Además, si la API responde 401 (token vencido o revocado), borra la sesión
 * y vuelve a la pantalla de ingreso.
 *
 * Uso:
 *   api.productos(...).enqueue(new Respuesta<Lista<Producto>>(this) {
 *       protected void exito(Lista<Producto> lista) { ... }
 *   });
 *
 * enqueue() hace el pedido en segundo plano (Android no permite usar la red
 * en el hilo de la pantalla) y llama a estos métodos de vuelta en el hilo de
 * la pantalla, donde ya se pueden tocar las vistas.
 */
public abstract class Respuesta<T> implements Callback<T> {

    private final Activity pantalla;

    protected Respuesta(Activity pantalla) {
        this.pantalla = pantalla;
    }

    protected abstract void exito(T datos);

    /** Por defecto muestra el mensaje en un aviso corto (Toast). Se puede reemplazar. */
    protected void error(ErrorApi error) {
        Toast.makeText(pantalla, error.mensaje, Toast.LENGTH_LONG).show();
    }

    /** Se llama siempre al terminar (bien o mal): sirve para ocultar el "cargando". */
    protected void alTerminar() {
    }

    @Override
    public final void onResponse(Call<T> llamada, Response<T> respuesta) {
        if (pantalla.isFinishing()) return;
        alTerminar();

        if (respuesta.isSuccessful()) {
            exito(respuesta.body());
            return;
        }

        if (respuesta.code() == 401 && new Preferencias(pantalla).haySesion()) {
            new Preferencias(pantalla).cerrarSesion();
            Toast.makeText(pantalla, "Tu sesión venció. Ingresá de nuevo.", Toast.LENGTH_LONG).show();
            Intent ingreso = new Intent(pantalla, IngresoActivity.class);
            ingreso.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
            pantalla.startActivity(ingreso);
            return;
        }

        error(leerError(respuesta.errorBody(), respuesta.code()));
    }

    @Override
    public final void onFailure(Call<T> llamada, Throwable problema) {
        if (pantalla.isFinishing()) return;
        alTerminar();

        // El detalle técnico queda en Logcat (filtrar por "CoCo") para poder
        // saber la causa real: servidor apagado, dirección mal escrita,
        // tiempo de espera agotado, respuesta que no se pudo leer, etc.
        android.util.Log.e("CoCo", "Falló el pedido " + llamada.request().url(), problema);

        ErrorApi error = new ErrorApi();
        error.codigo = "sin_conexion";
        error.mensaje = "No se pudo conectar con CoCo. Revisá el wifi y que el servidor esté prendido."
                + "\n(" + llamada.request().url().host() + ":" + llamada.request().url().port()
                + " · " + problema.getClass().getSimpleName() + ")";
        error(error);
    }

    /** Convierte el cuerpo del error ({mensaje, codigo, errores}) en un objeto. */
    private static ErrorApi leerError(ResponseBody cuerpo, int codigoHttp) {
        ErrorApi error = null;
        try {
            if (cuerpo != null) {
                error = new Gson().fromJson(cuerpo.string(), ErrorApi.class);
            }
        } catch (IOException | RuntimeException ignorado) {
            // Si el cuerpo no es el JSON esperado, se usa el mensaje genérico.
        }
        if (error == null || error.mensaje == null) {
            error = new ErrorApi();
            error.codigo = "error_desconocido";
            // El número ayuda a buscar la causa: 500 = error en el servidor
            // (ver api-web/storage/logs/laravel.log), 404 = no existe, etc.
            error.mensaje = "Ocurrió un error. Probá de nuevo. (código " + codigoHttp + ")";
        }
        return error;
    }

    /** Primer mensaje de error de un campo, o null si ese campo no tiene errores. */
    public static String errorDeCampo(ErrorApi error, String campo) {
        if (error.errores == null || !error.errores.containsKey(campo)) return null;
        java.util.List<String> mensajes = error.errores.get(campo);
        return mensajes == null || mensajes.isEmpty() ? null : mensajes.get(0);
    }
}
