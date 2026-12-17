package ar.coco.app.ui;

import android.view.LayoutInflater;
import android.view.View;
import android.view.ViewGroup;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.recyclerview.widget.RecyclerView;

import java.util.ArrayList;
import java.util.List;

import ar.coco.app.R;
import ar.coco.app.api.modelos.Producto;
import ar.coco.app.util.Formato;

/**
 * Adaptador de la lista de Stock (M-06).
 *
 * Un RecyclerView no sabe nada de productos: le pregunta al adaptador cuántas
 * filas hay (getItemCount), cómo crear una fila vacía (onCreateViewHolder) y
 * cómo llenarla con un producto (onBindViewHolder). Las filas se "reciclan"
 * al hacer scroll, por eso la lista es fluida aunque tenga muchos productos.
 */
class ProductoAdapter extends RecyclerView.Adapter<ProductoAdapter.Fila> {

    /** Qué hacer cuando se toca una fila (lo decide la pantalla). */
    interface AlTocar {
        void producto(Producto producto);
    }

    private final List<Producto> productos = new ArrayList<>();
    private final AlTocar alTocar;

    ProductoAdapter(AlTocar alTocar) {
        this.alTocar = alTocar;
    }

    /** Reemplaza la lista (página 1) o agrega al final (páginas siguientes). */
    void mostrar(List<Producto> nuevos, boolean agregar) {
        if (!agregar) productos.clear();
        productos.addAll(nuevos);
        notifyDataSetChanged();
    }

    @NonNull
    @Override
    public Fila onCreateViewHolder(@NonNull ViewGroup padre, int tipo) {
        View vista = LayoutInflater.from(padre.getContext()).inflate(R.layout.item_producto, padre, false);
        return new Fila(vista);
    }

    @Override
    public void onBindViewHolder(@NonNull Fila fila, int posicion) {
        Producto p = productos.get(posicion);
        fila.nombre.setText(p.marcas == null ? p.nombre : p.nombre + " (" + p.marcas + ")");

        // Debajo del nombre: la categoría y, si corresponde, el aviso de vencimiento.
        String detalle = p.categoria.nombre;
        if (p.fecha_vencimiento != null) {
            detalle += " · vence " + Formato.fecha(p.fecha_vencimiento) + (p.por_vencer ? " ⚠" : "");
        }
        fila.detalle.setText(detalle);

        fila.stock.setText(Formato.cantidad(p.stock_actual, p.unidad.codigo));
        Semaforo.pintar(fila.semaforo, p.indicador);
        fila.itemView.setOnClickListener(v -> alTocar.producto(p));
    }

    @Override
    public int getItemCount() {
        return productos.size();
    }

    /** Guarda las vistas de una fila para no buscarlas (findViewById) cada vez. */
    static class Fila extends RecyclerView.ViewHolder {
        final View semaforo;
        final TextView nombre;
        final TextView detalle;
        final TextView stock;

        Fila(View vista) {
            super(vista);
            semaforo = vista.findViewById(R.id.semaforo);
            nombre = vista.findViewById(R.id.nombre);
            detalle = vista.findViewById(R.id.detalle);
            stock = vista.findViewById(R.id.stock);
        }
    }
}
