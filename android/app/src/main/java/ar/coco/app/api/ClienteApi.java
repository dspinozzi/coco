package ar.coco.app.api;

import android.content.Context;
import android.content.pm.ApplicationInfo;

import java.util.concurrent.TimeUnit;

import ar.coco.app.util.Preferencias;
import okhttp3.OkHttpClient;
import okhttp3.Request;
import okhttp3.logging.HttpLoggingInterceptor;
import retrofit2.Retrofit;
import retrofit2.converter.gson.GsonConverterFactory;

/**
 * Arma el cliente HTTP que habla con la API.
 *
 * Cada pedido pasa por un "interceptor" que le agrega dos encabezados:
 *  - Accept: application/json → Laravel contesta siempre JSON, también los errores.
 *  - Authorization: Bearer <token> → quién es la persona (Laravel Sanctum).
 *
 * Se crea de nuevo cada vez que se pide (crear()) porque la dirección del
 * servidor o el token pueden cambiar; es un objeto liviano.
 */
public final class ClienteApi {

    private ClienteApi() {
    }

    public static ApiCoco crear(Context context) {
        Preferencias preferencias = new Preferencias(context);
        // El token se lee una sola vez, al crear el cliente. Así, si la persona
        // toca "Salir" y el token se borra mientras el pedido todavía está en
        // camino, ese pedido igual sale con el token (y el servidor lo anula).
        final String token = preferencias.token();

        OkHttpClient.Builder http = new OkHttpClient.Builder()
                .connectTimeout(10, TimeUnit.SECONDS)
                .readTimeout(20, TimeUnit.SECONDS)
                .addInterceptor(cadena -> {
                    Request.Builder pedido = cadena.request().newBuilder()
                            .header("Accept", "application/json");
                    if (token != null) {
                        pedido.header("Authorization", "Bearer " + token);
                    }
                    return cadena.proceed(pedido.build());
                });

        // Solo en la versión de desarrollo: muestra cada pedido y respuesta en
        // Logcat (pestaña de Android Studio), muy útil para depurar.
        boolean esDesarrollo = (context.getApplicationInfo().flags & ApplicationInfo.FLAG_DEBUGGABLE) != 0;
        if (esDesarrollo) {
            HttpLoggingInterceptor registro = new HttpLoggingInterceptor();
            registro.setLevel(HttpLoggingInterceptor.Level.BODY);
            registro.redactHeader("Authorization"); // el token no se escribe en el registro
            http.addInterceptor(registro);
        }

        return new Retrofit.Builder()
                .baseUrl(direccionBase(preferencias.servidor()))
                .client(http.build())
                .addConverterFactory(GsonConverterFactory.create())
                .build()
                .create(ApiCoco.class);
    }

    /** "http://192.168.0.10:8000" → "http://192.168.0.10:8000/api/v1/" (Retrofit exige la barra final). */
    static String direccionBase(String servidor) {
        String base = servidor.trim();
        while (base.endsWith("/")) {
            base = base.substring(0, base.length() - 1);
        }
        return base + "/api/v1/";
    }
}
