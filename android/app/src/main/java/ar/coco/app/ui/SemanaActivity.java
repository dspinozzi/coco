package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.view.LayoutInflater;
import android.view.Menu;
import android.view.MenuItem;
import android.view.View;
import android.widget.LinearLayout;
import android.widget.ProgressBar;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;
import androidx.core.content.ContextCompat;

import java.time.DayOfWeek;
import java.time.LocalDate;
import java.time.format.DateTimeFormatter;
import java.time.temporal.TemporalAdjusters;
import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.api.modelos.MenuResumen;
import ar.coco.app.util.Preferencias;

/**
 * M-05 Calendario de la semana (CU-22), solo para consultar.
 *
 * Muestra de lunes a domingo los menús programados (GET /menus?desde=&hasta=),
 * con flechas para ir a la semana anterior o siguiente. Programar y quitar
 * menús se hace desde la web, donde hay más lugar (decisión de la Etapa 2:
 * la app es para operar el día a día; la web, para planificar).
 */
public class SemanaActivity extends AppCompatActivity {

    private Preferencias preferencias;
    private LinearLayout dias;
    private TextView textoSemana;
    private ProgressBar cargando;

    /** Lunes de la semana que se muestra. */
    private LocalDate lunes = HoyActivity.hoy().with(TemporalAdjusters.previousOrSame(DayOfWeek.MONDAY));

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        preferencias = new Preferencias(this);
        if (!preferencias.hayComedor()) {
            startActivity(new Intent(this, ComedoresActivity.class));
            finish();
            return;
        }
        setContentView(R.layout.activity_semana);
        Barra.preparar(this, getString(R.string.semana), false);
        Barra.conComedor(this);
        Navegacion.preparar(this, R.id.navSemana);

        dias = findViewById(R.id.dias);
        textoSemana = findViewById(R.id.fecha);
        cargando = findViewById(R.id.cargando);
        findViewById(R.id.anterior).setOnClickListener(v -> mover(-1));
        findViewById(R.id.siguiente).setOnClickListener(v -> mover(1));
        cargar();
    }

    /** Al volver (por ejemplo, de la bandeja de avisos) se actualiza el número de la campana. */
    @Override
    protected void onResume() {
        super.onResume();
        invalidateOptionsMenu();
    }

    private void mover(int semanas) {
        lunes = lunes.plusWeeks(semanas);
        cargar();
    }

    private void cargar() {
        LocalDate domingo = lunes.plusDays(6);
        DateTimeFormatter corto = DateTimeFormatter.ofPattern("dd/MM");
        textoSemana.setText(lunes.format(corto) + " al " + domingo.format(corto));
        cargando.setVisibility(View.VISIBLE);
        ClienteApi.crear(this).calendario(preferencias.comedorId(), lunes.toString(), domingo.toString())
                .enqueue(new Respuesta<Lista<MenuResumen>>(this) {
                    @Override
                    protected void exito(Lista<MenuResumen> lista) {
                        mostrar(lista.data);
                    }

                    @Override
                    protected void alTerminar() {
                        cargando.setVisibility(View.GONE);
                    }
                });
    }

    /** Un bloque por día (de lunes a domingo), con una línea por menú. */
    private void mostrar(List<MenuResumen> menus) {
        dias.removeAllViews();
        LayoutInflater inflador = getLayoutInflater();
        for (int i = 0; i < 7; i++) {
            LocalDate dia = lunes.plusDays(i);
            View bloque = inflador.inflate(R.layout.item_dia_semana, dias, false);
            TextView titulo = bloque.findViewById(R.id.dia);
            titulo.setText(HoyActivity.nombreDelDia(dia));
            LinearLayout lista = bloque.findViewById(R.id.menus);

            boolean hay = false;
            for (MenuResumen menu : menus) {
                if (!dia.toString().equals(menu.fecha)) continue;
                hay = true;
                TextView linea = new TextView(this);
                linea.setPadding(0, 6, 0, 0);
                linea.setTextSize(16);
                linea.setText(menu.turno + ": " + menu.receta + "  ·  " + estado(menu));
                lista.addView(linea);
            }
            if (!hay) {
                TextView nada = new TextView(this);
                nada.setText("Sin menú");
                nada.setTextColor(ContextCompat.getColor(this, R.color.coco_gris));
                lista.addView(nada);
            }
            dias.addView(bloque);
        }
    }

    private static String estado(MenuResumen menu) {
        if ("confirmado".equals(menu.estado)) return "Cocinado · stock descontado";
        if ("no_realizado".equals(menu.estado)) return "No se cocinó";
        return menu.sin_confirmar ? "Sin confirmar" : "Programado";
    }

    @Override
    public boolean onCreateOptionsMenu(Menu menu) {
        getMenuInflater().inflate(R.menu.menu_principal, menu);
        Barra.campana(this, menu);
        return true;
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
