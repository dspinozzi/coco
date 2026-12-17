package ar.coco.app.ui;

import android.content.Intent;
import android.os.Bundle;
import android.view.View;
import android.view.ViewGroup;
import android.widget.ArrayAdapter;
import android.widget.ListView;
import android.widget.ProgressBar;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import java.util.ArrayList;
import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.ClienteApi;
import ar.coco.app.api.Respuesta;
import ar.coco.app.api.modelos.ComedorResumen;
import ar.coco.app.api.modelos.Lista;
import ar.coco.app.util.Preferencias;

/**
 * M-02 Mis comedores (CU-13). Una persona puede participar en varios
 * comedores con roles distintos en cada uno; acá elige con cuál trabajar.
 *
 * La lista sale de GET /comedores. Al tocar uno se guardan su id, su nombre
 * y los roles de la persona en él, y se abre Hoy (si cocina o planifica)
 * o Stock (el resto).
 *
 * Cada fila muestra el nombre del comedor y, debajo, los roles de la persona
 * en ese comedor ("Cocinero, Encargado de stock"), porque pueden ser
 * distintos en cada uno (pedido de David, 17/12).
 */
public class ComedoresActivity extends AppCompatActivity {

    private final List<ComedorResumen> comedores = new ArrayList<>();
    private ArrayAdapter<ComedorResumen> adaptador;
    private ProgressBar cargando;
    private TextView vacio;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_comedores);
        Barra.preparar(this, getString(R.string.mis_comedores), false);

        cargando = findViewById(R.id.cargando);
        vacio = findViewById(R.id.vacio);
        ListView lista = findViewById(R.id.lista);

        // ArrayAdapter con la fila de dos líneas de Android (simple_list_item_2):
        // arriba el nombre del comedor y abajo mis roles en él.
        adaptador = new ArrayAdapter<ComedorResumen>(this, android.R.layout.simple_list_item_2, android.R.id.text1, comedores) {
            @Override
            public View getView(int posicion, View reciclada, ViewGroup padre) {
                View fila = super.getView(posicion, reciclada, padre);
                ComedorResumen comedor = getItem(posicion);
                ((TextView) fila.findViewById(android.R.id.text1)).setText(comedor.nombre);
                TextView roles = fila.findViewById(android.R.id.text2);
                roles.setText(Roles.nombres(comedor.mis_roles));
                roles.setTextColor(getColor(R.color.coco_gris));
                return fila;
            }
        };
        lista.setAdapter(adaptador);
        lista.setOnItemClickListener((padre, vista, posicion, id) -> elegir(comedores.get(posicion)));

        cargar();
    }

    private void cargar() {
        cargando.setVisibility(View.VISIBLE);
        ClienteApi.crear(this).misComedores().enqueue(new Respuesta<Lista<ComedorResumen>>(this) {
            @Override
            protected void exito(Lista<ComedorResumen> lista) {
                comedores.clear();
                comedores.addAll(lista.data);
                adaptador.notifyDataSetChanged();
                vacio.setVisibility(comedores.isEmpty() ? View.VISIBLE : View.GONE);
            }

            @Override
            protected void alTerminar() {
                cargando.setVisibility(View.GONE);
            }
        });
    }

    private void elegir(ComedorResumen comedor) {
        new Preferencias(this).guardarComedor(comedor.id, comedor.nombre, comedor.mis_roles);
        Intent inicio = new Intent(this, Navegacion.pantallaInicial(new Preferencias(this)));
        // Se limpia la pila: "atrás" desde la pantalla inicial sale de la app y no vuelve acá.
        inicio.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        startActivity(inicio);
    }

    @Override
    public boolean onCreateOptionsMenu(android.view.Menu menu) {
        getMenuInflater().inflate(R.menu.menu_principal, menu);
        menu.findItem(R.id.menuCambiarComedor).setVisible(false); // ya estamos acá
        menu.findItem(R.id.menuAvisos).setVisible(false); // los avisos son de un comedor: todavía no se eligió
        return true;
    }

    @Override
    public boolean onOptionsItemSelected(android.view.MenuItem item) {
        return Barra.alElegirDelMenu(this, item) || super.onOptionsItemSelected(item);
    }
}
