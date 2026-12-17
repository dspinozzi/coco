package ar.coco.app.ui;

import android.content.ActivityNotFoundException;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.graphics.Matrix;
import android.media.ExifInterface;
import android.net.Uri;
import android.os.Bundle;
import android.view.MenuItem;
import android.view.View;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.ProgressBar;
import android.widget.RadioGroup;
import android.widget.Spinner;
import android.widget.Toast;

import androidx.activity.result.ActivityResultLauncher;
import androidx.activity.result.contract.ActivityResultContracts;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.FileProvider;

import com.google.android.material.textfield.TextInputEditText;
import com.google.android.material.textfield.TextInputLayout;

import java.io.File;
import java.io.FileOutputStream;
import java.io.IOException;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.CategoriaGasto;
import ar.coco.app.api.modelos.ErrorApi;
import ar.coco.app.api.modelos.Gasto;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.util.Formato;
import ar.coco.app.util.Preferencias;
import okhttp3.MediaType;
import okhttp3.MultipartBody;
import okhttp3.RequestBody;

/**
 * M-13 Cargar gasto o donación en dinero (CU-27).
 *
 * Quién la ve: ADMIN y GASTOS (el menú solo la ofrece a esos roles y el
 * servidor lo vuelve a controlar). Se eligió una sola pantalla corta, con
 * "hoy" como fecha por defecto, porque el caso típico es cargar el ticket
 * apenas se hace la compra.
 *
 * La app NO hace cuentas de dinero: manda el monto como texto y muestra el
 * total del mes que le devuelve el servidor (RN de gastos en ServicioGastos).
 *
 * Foto del ticket: se usa la app de cámara del teléfono (contrato
 * TakePicture). La cámara escribe la foto en un archivo del caché de CoCo
 * que le prestamos con un FileProvider; así no hace falta pedir el permiso
 * de cámara. Antes de subirla se achica (lado mayor 1600 px, JPEG 80 %):
 * una foto de 4 MB queda en unos 300 KB, que suben bien con datos móviles.
 */
public class GastoActivity extends AppCompatActivity {

    /** Lado mayor de la foto que se sube, en píxeles. Se lee bien un ticket. */
    private static final int LADO_MAXIMO = 1600;

    private RadioGroup tipo;
    private TextInputEditText fecha;
    private TextInputLayout campoFecha;
    private Spinner categoria;
    private TextInputLayout campoMonto;
    private TextInputEditText monto;
    private TextInputLayout campoDonante;
    private TextInputEditText donante;
    private TextInputEditText descripcion;
    private ImageView miniatura;
    private Button botonFoto;
    private Button botonQuitarFoto;
    private Button botonGuardar;
    private ProgressBar cargando;

    /** Archivo donde la cámara escribe la foto original. */
    private File fotoOriginal;
    /** Foto ya achicada, lista para subir (null si no hay foto). */
    private File fotoLista;

    /**
     * Lanzador de la cámara. Se registra al crear la pantalla (Android lo
     * exige así) y se usa al tocar "Sacar foto del ticket".
     */
    private final ActivityResultLauncher<Uri> camara =
            registerForActivityResult(new ActivityResultContracts.TakePicture(), salioBien -> {
                if (Boolean.TRUE.equals(salioBien)) {
                    prepararFoto();
                }
            });

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_gasto);
        Barra.preparar(this, getString(R.string.cargar_gasto), true);

        tipo = findViewById(R.id.tipo);
        campoFecha = findViewById(R.id.campoFecha);
        fecha = findViewById(R.id.fecha);
        categoria = findViewById(R.id.categoria);
        campoMonto = findViewById(R.id.campoMonto);
        monto = findViewById(R.id.monto);
        campoDonante = findViewById(R.id.campoDonante);
        donante = findViewById(R.id.donante);
        descripcion = findViewById(R.id.descripcion);
        miniatura = findViewById(R.id.miniatura);
        botonFoto = findViewById(R.id.botonFoto);
        botonQuitarFoto = findViewById(R.id.botonQuitarFoto);
        botonGuardar = findViewById(R.id.botonGuardar);
        cargando = findViewById(R.id.cargando);

        // Fecha: de hace un mes a hoy. Lo de antes ya es un mes cerrado y
        // tampoco se aceptan fechas futuras (el servidor lo controla igual).
        Calendar hoy = Calendar.getInstance();
        Calendar haceUnMes = Calendar.getInstance();
        haceUnMes.add(Calendar.MONTH, -1);
        haceUnMes.set(Calendar.DAY_OF_MONTH, 1);
        SelectorFecha.enlazarEntre(fecha, haceUnMes, hoy);

        tipo.setOnCheckedChangeListener((grupo, elegido) -> mostrarSegunTipo());
        botonFoto.setOnClickListener(v -> sacarFoto());
        botonQuitarFoto.setOnClickListener(v -> quitarFoto());
        botonGuardar.setOnClickListener(v -> guardar());

        mostrarSegunTipo();
        cargarCategorias();
    }

    private boolean esDonacion() {
        return tipo.getCheckedRadioButtonId() == R.id.tipoDonacion;
    }

    /** La donación no tiene categoría ni ticket, pero sí puede decir quién donó. */
    private void mostrarSegunTipo() {
        boolean donacion = esDonacion();
        findViewById(R.id.bloqueCategoria).setVisibility(donacion ? View.GONE : View.VISIBLE);
        findViewById(R.id.bloqueFoto).setVisibility(donacion ? View.GONE : View.VISIBLE);
        findViewById(R.id.ayudaDonacion).setVisibility(donacion ? View.VISIBLE : View.GONE);
        campoDonante.setVisibility(donacion ? View.VISIBLE : View.GONE);
    }

    /** Trae las categorías del comedor y deja en la lista solo las activas. */
    private void cargarCategorias() {
        long comedor = new Preferencias(this).comedorId();
        ClienteApi.crear(this).categoriasGasto(comedor).enqueue(new Respuesta<Lista<CategoriaGasto>>(this) {
            @Override
            protected void exito(Lista<CategoriaGasto> lista) {
                List<CategoriaGasto> activas = new ArrayList<>();
                for (CategoriaGasto una : lista.data) {
                    if (una.activo) activas.add(una);
                }
                ArrayAdapter<CategoriaGasto> adaptador =
                        new ArrayAdapter<>(GastoActivity.this, android.R.layout.simple_spinner_item, activas);
                adaptador.setDropDownViewResource(android.R.layout.simple_spinner_dropdown_item);
                categoria.setAdapter(adaptador);
            }
        });
    }

    // ------------------------------------------------------------------ foto

    private void sacarFoto() {
        try {
            File carpeta = new File(getCacheDir(), "tickets");
            if (!carpeta.exists() && !carpeta.mkdirs()) {
                throw new IOException("No se pudo crear la carpeta de tickets");
            }
            fotoOriginal = new File(carpeta, "original.jpg");
            Uri destino = FileProvider.getUriForFile(this, getPackageName() + ".archivos", fotoOriginal);
            camara.launch(destino);
        } catch (IOException | ActivityNotFoundException e) {
            Toast.makeText(this, R.string.sin_camara, Toast.LENGTH_LONG).show();
        }
    }

    /**
     * Achica la foto en segundo plano (decodificar una foto grande en el hilo
     * de la pantalla la congelaría un momento) y muestra la miniatura.
     */
    private void prepararFoto() {
        ocupado(true);
        new Thread(() -> {
            File lista = achicar(fotoOriginal);
            runOnUiThread(() -> {
                ocupado(false);
                fotoLista = lista;
                if (lista == null) {
                    Toast.makeText(this, "No se pudo leer la foto. Probá de nuevo.", Toast.LENGTH_LONG).show();
                    return;
                }
                miniatura.setImageBitmap(BitmapFactory.decodeFile(lista.getAbsolutePath()));
                miniatura.setVisibility(View.VISIBLE);
                botonFoto.setText(R.string.otra_foto);
                botonQuitarFoto.setVisibility(View.VISIBLE);
            });
        }).start();
    }

    /**
     * Devuelve una copia de la foto con el lado mayor en LADO_MAXIMO y
     * derecha (las cámaras suelen guardar la foto "acostada" y anotan el giro
     * en los datos EXIF; al recomprimir esos datos se pierden, así que se gira
     * acá). Devuelve null si algo falla.
     */
    private File achicar(File original) {
        try {
            // 1) Leer solo el tamaño, sin cargar la imagen.
            BitmapFactory.Options opciones = new BitmapFactory.Options();
            opciones.inJustDecodeBounds = true;
            BitmapFactory.decodeFile(original.getAbsolutePath(), opciones);
            int ladoMayor = Math.max(opciones.outWidth, opciones.outHeight);
            if (ladoMayor <= 0) return null;

            // 2) Cargarla salteando píxeles (potencia de 2) para ahorrar memoria.
            int salto = 1;
            while (ladoMayor / (salto * 2) >= LADO_MAXIMO) salto *= 2;
            opciones = new BitmapFactory.Options();
            opciones.inSampleSize = salto;
            Bitmap imagen = BitmapFactory.decodeFile(original.getAbsolutePath(), opciones);
            if (imagen == null) return null;

            // 3) Escalar al tamaño exacto y girar según EXIF, en un solo paso.
            Matrix ajuste = new Matrix();
            float escala = Math.min(1f, (float) LADO_MAXIMO / Math.max(imagen.getWidth(), imagen.getHeight()));
            ajuste.postScale(escala, escala);
            ajuste.postRotate(grados(original));
            Bitmap final_ = Bitmap.createBitmap(imagen, 0, 0, imagen.getWidth(), imagen.getHeight(), ajuste, true);

            // 4) Guardar como JPEG al 80 %.
            File destino = new File(original.getParentFile(), "ticket.jpg");
            try (FileOutputStream salida = new FileOutputStream(destino)) {
                final_.compress(Bitmap.CompressFormat.JPEG, 80, salida);
            }
            return destino;
        } catch (IOException | OutOfMemoryError e) {
            return null;
        }
    }

    /** Cuántos grados hay que girar la foto según lo que anotó la cámara. */
    private static int grados(File foto) throws IOException {
        int orientacion = new ExifInterface(foto.getAbsolutePath())
                .getAttributeInt(ExifInterface.TAG_ORIENTATION, ExifInterface.ORIENTATION_NORMAL);
        switch (orientacion) {
            case ExifInterface.ORIENTATION_ROTATE_90: return 90;
            case ExifInterface.ORIENTATION_ROTATE_180: return 180;
            case ExifInterface.ORIENTATION_ROTATE_270: return 270;
            default: return 0;
        }
    }

    private void quitarFoto() {
        fotoLista = null;
        miniatura.setImageDrawable(null);
        miniatura.setVisibility(View.GONE);
        botonFoto.setText(R.string.sacar_foto_ticket);
        botonQuitarFoto.setVisibility(View.GONE);
    }

    // --------------------------------------------------------------- guardar

    private void guardar() {
        campoMonto.setError(null);
        campoFecha.setError(null);

        String escrito = IngresoActivity.texto(monto);
        if (escrito.isEmpty()) {
            campoMonto.setError(getString(R.string.escribi_el_monto));
            return;
        }
        boolean donacion = esDonacion();
        CategoriaGasto elegida = (CategoriaGasto) categoria.getSelectedItem();
        if (!donacion && elegida == null) {
            Toast.makeText(this, R.string.elegi_categoria, Toast.LENGTH_LONG).show();
            return;
        }

        // Un formulario "multipart" lleva cada campo como una parte de texto
        // y, si hay, la foto como parte de archivo (ver GastoRequest en Laravel).
        Map<String, RequestBody> datos = new HashMap<>();
        datos.put("tipo", texto(donacion ? "donacion" : "gasto"));
        datos.put("fecha", texto(SelectorFecha.valor(fecha)));
        // "18.500,50" o "18500,50" → "18500.50": los puntos de miles se sacan.
        datos.put("monto", texto(Formato.paraApi(escrito.replace(".", ""))));
        String queCompro = IngresoActivity.texto(descripcion);
        if (!queCompro.isEmpty()) datos.put("descripcion", texto(queCompro));
        if (donacion) {
            String quien = IngresoActivity.texto(donante);
            if (!quien.isEmpty()) datos.put("donante", texto(quien));
        } else {
            datos.put("categoria_id", texto(String.valueOf(elegida.id)));
        }

        MultipartBody.Part foto = null;
        if (!donacion && fotoLista != null) {
            foto = MultipartBody.Part.createFormData("foto_comprobante", "ticket.jpg",
                    RequestBody.create(fotoLista, MediaType.parse("image/jpeg")));
        }

        ocupado(true);
        long comedor = new Preferencias(this).comedorId();
        ClienteApi.crear(this).registrarGasto(comedor, datos, foto).enqueue(new Respuesta<Gasto.Guardado>(this) {
            @Override
            protected void exito(Gasto.Guardado guardado) {
                String mensaje = donacion
                        ? getString(R.string.donacion_guardada)
                        : getString(R.string.gasto_guardado, Formato.dinero(guardado.total_gastado_mes));
                Toast.makeText(GastoActivity.this, mensaje, Toast.LENGTH_LONG).show();
                finish();
            }

            @Override
            protected void error(ErrorApi error) {
                String deMonto = errorDeCampo(error, "monto");
                String deFecha = errorDeCampo(error, "fecha");
                if (deMonto == null && deFecha == null) {
                    super.error(error); // categoría, foto o reglas del mes: aviso general
                    return;
                }
                campoMonto.setError(deMonto);
                campoFecha.setError(deFecha);
            }

            @Override
            protected void alTerminar() {
                ocupado(false);
            }
        });
    }

    /** Parte de texto plano del formulario multipart. */
    private static RequestBody texto(String valor) {
        return RequestBody.create(valor == null ? "" : valor, MediaType.parse("text/plain"));
    }

    private void ocupado(boolean siONo) {
        cargando.setVisibility(siONo ? View.VISIBLE : View.GONE);
        botonGuardar.setEnabled(!siONo);
        botonFoto.setEnabled(!siONo);
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
