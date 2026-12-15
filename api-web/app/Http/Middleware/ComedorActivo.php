<?php

namespace App\Http\Middleware;

use App\Models\Comedor;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Aislamiento por comedor (RN-01, SEG-06).
 *
 * Toda ruta de datos lleva el comedor: /comedores/{comedor}/... Este
 * middleware (un "filtro" que corre antes del controlador) verifica que la
 * persona tenga una membresía ACTIVA en ese comedor y que el comedor esté
 * activo. Si no, responde 404 y no 403: así quien prueba números de comedor
 * al azar no puede saber cuáles existen.
 *
 * Si pasa, deja la membresía guardada en el pedido para no volver a buscarla
 * y la comparte con las vistas web (para mostrar el nombre del comedor y los
 * roles en el menú).
 */
class ComedorActivo
{
    public function handle(Request $request, Closure $next): Response
    {
        $comedor = $request->route('comedor');

        // Normalmente Laravel ya convirtió el número de la URL en un Comedor
        // ("route model binding"); si no, lo buscamos.
        if (! $comedor instanceof Comedor) {
            $comedor = Comedor::find($comedor);
        }

        $membresia = ($comedor && $comedor->activo)
            ? $request->user()?->membresiaEn($comedor)
            : null;

        abort_if($membresia === null, 404);

        // Recursos anidados (/comedores/5/turnos/9): el turno 9 tiene que ser
        // del comedor 5. Si es de otro comedor se responde 404, igual que si
        // no existiera (SEG-06). Se revisa acá, una sola vez, para todos los
        // modelos que tengan columna comedor_id: turnos, invitaciones,
        // membresías y, más adelante, productos, recetas, menús, gastos…
        foreach ($request->route()->parameters() as $parametro) {
            if ($parametro instanceof Model && $parametro !== $comedor
                && array_key_exists('comedor_id', $parametro->getAttributes())) {
                abort_if((int) $parametro->comedor_id !== $comedor->id, 404);
            }
        }

        $request->attributes->set('membresia', $membresia);
        View::share('comedorActual', $comedor);
        View::share('membresiaActual', $membresia);

        return $next($request);
    }
}
