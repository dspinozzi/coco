<?php

namespace App\Servicios;

use App\Enums\EstadoMenu;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\Producto;
use App\Models\Receta;
use App\Models\Usuario;
use App\Soporte\Cantidad;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Reglas de negocio de las recetas (CU-01).
 *
 * Una receta es el "molde" de una comida: nombre, para cuántas porciones
 * rinde y qué cantidad de cada producto lleva para ese rinde. No tiene fecha:
 * la fecha la pone la programación (CU-02, ServicioProgramacion).
 *
 * RN-02: nombre único en el comedor, rinde > 0, al menos un ingrediente; cada
 * ingrediente es un producto del mismo comedor, aparece una sola vez y tiene
 * cantidad > 0 en la unidad del producto.
 */
class ServicioRecetas
{
    /** Columnas de la receta que vienen del formulario. */
    private const CAMPOS = ['nombre', 'descripcion', 'porciones_base'];

    /** Recetas del comedor para el listado, con búsqueda por comienzo de palabra. */
    public function consulta(Comedor $comedor, ?string $buscar = null, bool $incluirInactivas = false): Builder
    {
        $consulta = $comedor->recetas()->getQuery()
            ->with('ingredientes.producto.unidad')
            ->orderBy('nombre');

        if (! $incluirInactivas) {
            $consulta->where('activo', true);
        }

        $texto = trim((string) $buscar);
        if ($texto !== '') {
            // Igual que en productos: "arr" encuentra "Arroz con pollo" y
            // "Guiso de arroz". Se escapan % y _ para que se busquen tal cual.
            $patron = addcslashes(mb_strtolower($texto), '%_\\');
            $consulta->where(function (Builder $q) use ($patron) {
                $q->whereRaw('LOWER(nombre) LIKE ?', [$patron.'%'])
                    ->orWhereRaw('LOWER(nombre) LIKE ?', ['% '.$patron.'%']);
            });
        }

        return $consulta;
    }

    /**
     * CU-01 flujo principal: crear la receta con sus ingredientes en una
     * sola transacción (o se guarda todo o no se guarda nada).
     *
     * @param  array{nombre: string, descripcion?: ?string, porciones_base: int, ingredientes: array<array{producto_id: int, cantidad: string}>}  $datos
     */
    public function crear(Comedor $comedor, Usuario $usuario, array $datos): Receta
    {
        $this->exigirNombreLibre($comedor, $datos['nombre']);
        $ingredientes = $this->validarIngredientes($comedor, $datos['ingredientes'] ?? []);

        return DB::transaction(function () use ($comedor, $usuario, $datos, $ingredientes) {
            // Arr::only: los ingredientes no son columnas de recetas (van a su tabla).
            $receta = new Receta(Arr::only($datos, self::CAMPOS));
            $receta->comedor()->associate($comedor);
            $receta->creado_por = $usuario->id;
            $receta->save();

            $receta->ingredientes()->createMany($ingredientes);

            return $receta->load('ingredientes.producto.unidad');
        });
    }

    /**
     * CU-01 FA1 Modificar. Se reemplaza la lista de ingredientes completa:
     * es más simple de entender que "agregar/quitar/cambiar" uno por uno.
     *
     * No hace falta tocar los menús: guardan solo receta_id, así que los que
     * todavía no se confirmaron (incluido el de hoy) ya usan la receta nueva.
     * Los confirmados guardan su propia copia en el consumo (RN-03, entrega 2).
     */
    public function actualizar(Receta $receta, array $datos): Receta
    {
        if (! $receta->activo) {
            throw new ErrorDeNegocio('receta_inactiva', 'La receta está desactivada.', 422);
        }
        if (isset($datos['nombre'])) {
            $this->exigirNombreLibre($receta->comedor, $datos['nombre'], $receta->id);
        }
        $ingredientes = $this->validarIngredientes($receta->comedor, $datos['ingredientes'] ?? []);

        return DB::transaction(function () use ($receta, $datos, $ingredientes) {
            $receta->fill(Arr::only($datos, self::CAMPOS))->save();
            $receta->ingredientes()->delete();
            $receta->ingredientes()->createMany($ingredientes);

            return $receta->load('ingredientes.producto.unidad');
        });
    }

    /**
     * CU-01 FA2 Desactivar: deja de ofrecerse para programar, pero no se
     * borra porque hay menús (pasados y quizás futuros) que la nombran.
     * Los menús futuros se mantienen: si hay que quitarlos, se hace con
     * CU-02 FA5 (la pantalla avisa cuántos son con menusFuturos()).
     */
    public function desactivar(Receta $receta): void
    {
        $receta->forceFill(['activo' => false])->save();
    }

    /** Cuántos menús programados (sin confirmar) tiene de hoy en adelante. */
    public function menusFuturos(Receta $receta): int
    {
        return $receta->menus()
            ->where('estado', EstadoMenu::Programado->value)
            ->whereDate('fecha', '>=', today())
            ->count();
    }

    /** E2: "Ya existe una receta con ese nombre" (sin distinguir mayúsculas). */
    private function exigirNombreLibre(Comedor $comedor, string $nombre, ?int $excepto = null): void
    {
        $existe = $comedor->recetas()
            ->whereRaw('LOWER(nombre) = ?', [mb_strtolower(trim($nombre))])
            ->when($excepto, fn ($q) => $q->whereKeyNot($excepto))
            ->exists();

        if ($existe) {
            throw new ErrorDeNegocio('nombre_repetido', 'Ya existe una receta con ese nombre.', 422, 'nombre');
        }
    }

    /**
     * RN-02 sobre los ingredientes. Devuelve las filas listas para guardar,
     * con la cantidad normalizada a 3 decimales ("2,5" → "2.500").
     *
     * @return array<array{producto_id: int, cantidad: string}>
     */
    private function validarIngredientes(Comedor $comedor, array $ingredientes): array
    {
        if ($ingredientes === []) {
            throw new ErrorDeNegocio('sin_ingredientes', 'La receta tiene que tener al menos un ingrediente.', 422, 'ingredientes');
        }

        $ids = array_map(fn ($i) => (int) $i['producto_id'], $ingredientes);
        if (count($ids) !== count(array_unique($ids))) {
            throw new ErrorDeNegocio('ingrediente_repetido',
                'Un producto aparece dos veces: sumá las cantidades en una sola línea.', 422, 'ingredientes');
        }

        // Los productos tienen que ser del comedor y estar activos (aislamiento, SEG-06).
        $validos = Producto::where('comedor_id', $comedor->id)->where('activo', true)
            ->whereIn('id', $ids)->pluck('id')->all();
        if (count($validos) !== count($ids)) {
            throw new ErrorDeNegocio('producto_invalido',
                'Algún ingrediente no es un producto activo de este comedor.', 422, 'ingredientes');
        }

        return array_map(function ($i) {
            $milesimas = Cantidad::aMilesimas($i['cantidad']);
            if ($milesimas <= 0) {
                throw new ErrorDeNegocio('cantidad_invalida', 'Cada ingrediente necesita una cantidad mayor que cero.', 422, 'ingredientes');
            }

            return ['producto_id' => (int) $i['producto_id'], 'cantidad' => Cantidad::aTexto($milesimas)];
        }, $ingredientes);
    }
}
