package ar.coco.app.api;

import ar.coco.app.api.modelos.Catalogos;
import ar.coco.app.api.modelos.ComedorResumen;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.Movimiento;
import ar.coco.app.api.modelos.PedidoMovimiento;
import ar.coco.app.api.modelos.PedidoProducto;
import ar.coco.app.api.modelos.PedidoSesion;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.api.modelos.ResultadoEscaneo;
import ar.coco.app.api.modelos.Sesion;
import retrofit2.Call;
import retrofit2.http.Body;
import retrofit2.http.DELETE;
import retrofit2.http.GET;
import retrofit2.http.POST;
import retrofit2.http.Path;
import retrofit2.http.Query;

/**
 * Los endpoints de la API de CoCo que usa la app, escritos como métodos Java.
 *
 * Retrofit lee las anotaciones (@GET, @POST, @Path…) y arma solo el pedido
 * HTTP. Las rutas son relativas a "http://servidor/api/v1/" (ver ClienteApi).
 * El detalle de cada una está en docs/entregables/anexos/openapi-v1.yaml.
 */
public interface ApiCoco {

    // ------------------------------------------------------------ Acceso (CU-10)

    @POST("sesiones")
    Call<Sesion> iniciarSesion(@Body PedidoSesion pedido);

    @DELETE("sesiones/actual")
    Call<Void> cerrarSesion();

    @GET("catalogos")
    Call<Catalogos> catalogos();

    // ------------------------------------------------------------ Comedores (CU-13)

    @GET("comedores")
    Call<Lista<ComedorResumen>> misComedores();

    // ------------------------------------------------------------ Stock (CU-18 a CU-21)

    @GET("comedores/{comedor}/productos")
    Call<Lista<Producto>> productos(
            @Path("comedor") long comedor,
            @Query("buscar") String buscar,
            @Query("filtro") String filtro,
            @Query("pagina") int pagina);

    @POST("comedores/{comedor}/productos")
    Call<Producto> crearProducto(@Path("comedor") long comedor, @Body PedidoProducto pedido);

    @GET("comedores/{comedor}/productos/{producto}")
    Call<Producto> producto(@Path("comedor") long comedor, @Path("producto") long producto);

    @GET("comedores/{comedor}/productos/{producto}/movimientos")
    Call<Lista<Movimiento>> movimientos(@Path("comedor") long comedor, @Path("producto") long producto);

    @POST("comedores/{comedor}/productos/{producto}/movimientos")
    Call<Movimiento> registrarMovimiento(
            @Path("comedor") long comedor,
            @Path("producto") long producto,
            @Body PedidoMovimiento pedido);

    @GET("comedores/{comedor}/escaneos/{codigo}")
    Call<ResultadoEscaneo> escanear(@Path("comedor") long comedor, @Path("codigo") String codigoBarras);
}
