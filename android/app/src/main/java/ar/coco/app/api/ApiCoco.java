package ar.coco.app.api;

import ar.coco.app.api.modelos.Aviso;
import ar.coco.app.api.modelos.CategoriaGasto;
import ar.coco.app.api.modelos.Gasto;
import ar.coco.app.api.modelos.Catalogos;
import ar.coco.app.api.modelos.ComedorResumen;
import ar.coco.app.api.modelos.Consumo;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.MenuDelDia;
import ar.coco.app.api.modelos.MenuResumen;
import ar.coco.app.api.modelos.MenusDelDia;
import ar.coco.app.api.modelos.PedidoAviso;
import ar.coco.app.api.modelos.PedidoCambioReceta;
import ar.coco.app.api.modelos.PedidoCodigo;
import ar.coco.app.api.modelos.PedidoConfirmacion;
import ar.coco.app.api.modelos.PedidoMotivo;
import ar.coco.app.api.modelos.PedidoSinProgramar;
import ar.coco.app.api.modelos.PreferenciaAviso;
import ar.coco.app.api.modelos.RecetaResumen;
import ar.coco.app.api.modelos.Turno;
import ar.coco.app.api.modelos.Movimiento;
import ar.coco.app.api.modelos.PedidoMovimiento;
import ar.coco.app.api.modelos.PedidoPostit;
import ar.coco.app.api.modelos.Postit;
import ar.coco.app.api.modelos.PedidoProducto;
import ar.coco.app.api.modelos.Estado;
import ar.coco.app.api.modelos.PedidoDispositivo;
import ar.coco.app.api.modelos.PedidoSesion;
import ar.coco.app.api.modelos.PedidoSesionGoogle;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.api.modelos.ResultadoEscaneo;
import ar.coco.app.api.modelos.Sesion;
import java.util.Map;

import okhttp3.MultipartBody;
import okhttp3.RequestBody;
import retrofit2.Call;
import retrofit2.http.Body;
import retrofit2.http.DELETE;
import retrofit2.http.GET;
import retrofit2.http.Multipart;
import retrofit2.http.POST;
import retrofit2.http.PUT;
import retrofit2.http.Part;
import retrofit2.http.PartMap;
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

    @GET("estado")
    Call<Estado> estado();

    @POST("sesiones")
    Call<Sesion> iniciarSesion(@Body PedidoSesion pedido);

    /** CU-32: anotar este celular para recibir push. */
    @POST("dispositivos")
    Call<Void> registrarDispositivo(@Body PedidoDispositivo pedido);

    /** CU-31: ingresar con el ID token que dio Google. */
    @POST("sesiones/google")
    Call<Sesion> iniciarSesionConGoogle(@Body PedidoSesionGoogle pedido);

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

    /** El código escaneado es otra marca de un producto que ya existe. */
    @POST("comedores/{comedor}/productos/{producto}/codigos")
    Call<Producto.Codigo> asociarCodigo(@Path("comedor") long comedor, @Path("producto") long producto, @Body PedidoCodigo pedido);

    @GET("comedores/{comedor}/escaneos/{codigo}")
    Call<ResultadoEscaneo> escanear(@Path("comedor") long comedor, @Path("codigo") String codigoBarras);

    // ------------------------------------------------------------ Cocina (CU-03, CU-04)

    /** Menús de una fecha (null = hoy en Buenos Aires). */
    @GET("comedores/{comedor}/menu-del-dia")
    Call<MenusDelDia> menuDelDia(@Path("comedor") long comedor, @Query("fecha") String fecha);

    /** Un menú; con "porciones", las cantidades vienen escaladas a ese número. */
    @GET("comedores/{comedor}/menus/{menu}")
    Call<MenuDelDia> menu(@Path("comedor") long comedor, @Path("menu") long menu, @Query("porciones") Integer porciones);

    @POST("comedores/{comedor}/menus/{menu}/confirmacion")
    Call<Consumo> confirmar(@Path("comedor") long comedor, @Path("menu") long menu, @Body PedidoConfirmacion pedido);

    @POST("comedores/{comedor}/menus/{menu}/cambio-receta")
    Call<MenuDelDia> cambiarReceta(@Path("comedor") long comedor, @Path("menu") long menu, @Body PedidoCambioReceta pedido);

    @POST("comedores/{comedor}/menus/{menu}/no-realizado")
    Call<MenuResumen> noRealizado(@Path("comedor") long comedor, @Path("menu") long menu, @Body PedidoMotivo pedido);

    @POST("comedores/{comedor}/menus")
    Call<MenuDelDia> cocinarSinProgramar(@Path("comedor") long comedor, @Body PedidoSinProgramar pedido);

    // ------------------------------------------------------------ Recetas, turnos y calendario

    @GET("comedores/{comedor}/recetas")
    Call<Lista<RecetaResumen>> recetas(@Path("comedor") long comedor);

    @GET("comedores/{comedor}/turnos")
    Call<Lista<Turno>> turnos(@Path("comedor") long comedor);

    /** Calendario (CU-22): menús entre dos fechas "AAAA-MM-DD". */
    @GET("comedores/{comedor}/menus")
    Call<Lista<MenuResumen>> calendario(@Path("comedor") long comedor, @Query("desde") String desde, @Query("hasta") String hasta);

    // ------------------------------------------------------------ Avisos (CU-23 a CU-25)

    /** Bandeja: primero los no leídos. En meta.no_leidos viene el número de la campana. */
    @GET("comedores/{comedor}/avisos")
    Call<Lista<Aviso>> avisos(@Path("comedor") long comedor, @Query("solo_no_leidos") Integer soloNoLeidos, @Query("pagina") int pagina);

    @PUT("comedores/{comedor}/avisos/{aviso}/lectura")
    Call<Void> leerAviso(@Path("comedor") long comedor, @Path("aviso") long aviso);

    @PUT("comedores/{comedor}/avisos/lectura")
    Call<Void> leerTodosLosAvisos(@Path("comedor") long comedor);

    @POST("comedores/{comedor}/avisos")
    Call<PedidoAviso.Enviado> enviarAviso(@Path("comedor") long comedor, @Body PedidoAviso pedido);

    @GET("comedores/{comedor}/preferencias-avisos")
    Call<PreferenciaAviso.Lista> preferenciasAvisos(@Path("comedor") long comedor);

    @PUT("comedores/{comedor}/preferencias-avisos")
    Call<PreferenciaAviso.Lista> guardarPreferenciasAvisos(@Path("comedor") long comedor, @Body PreferenciaAviso.Lista preferencias);

    // ------------------------------------------------------------ Gastos (CU-27, M-13)

    @GET("comedores/{comedor}/categorias-gasto")
    Call<Lista<CategoriaGasto>> categoriasGasto(@Path("comedor") long comedor);

    /**
     * Gasto o donación en dinero. Va como "multipart" (formulario con archivo)
     * porque puede llevar la foto del ticket; "foto" puede ser null.
     */
    @Multipart
    @POST("comedores/{comedor}/gastos")
    Call<Gasto.Guardado> registrarGasto(@Path("comedor") long comedor,
                                        @PartMap Map<String, RequestBody> datos,
                                        @Part MultipartBody.Part foto);

    // ------------------------------------------------------------ Post-its (CU-26)

    @GET("comedores/{comedor}/postits")
    Call<Lista<Postit>> postits(@Path("comedor") long comedor);

    @POST("comedores/{comedor}/postits")
    Call<Postit> pegarPostit(@Path("comedor") long comedor, @Body PedidoPostit pedido);

    /** "Sacar del tablero": el servidor lo archiva, no lo borra. */
    @DELETE("comedores/{comedor}/postits/{postit}")
    Call<Void> sacarPostit(@Path("comedor") long comedor, @Path("postit") long postit);
}
