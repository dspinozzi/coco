<?php

namespace App\Servicios;

use App\Enums\CodigoRol;
use App\Enums\ColorPostit;
use App\Excepciones\ErrorDeNegocio;
use App\Models\Comedor;
use App\Models\Postit;
use App\Models\Rol;
use App\Models\Usuario;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reglas del tablero de post-its (CU-26). La API y la web usan este mismo
 * servicio, así las reglas están escritas una sola vez.
 *
 *  - Vigente = no archivado y sin vencer ("mostrar hasta" vacío o de hoy en
 *    adelante). Un post-it vencido no se borra: deja de mostrarse solo.
 *  - Cada persona ve los post-its para todos, los dirigidos a alguno de sus
 *    roles y los que escribió ella. El Administrador ve todos, porque es
 *    quien ordena el tablero (puede sacar cualquiera, CU-26 FA1).
 *  - Sacar del tablero = archivar: queda quién y cuándo, no se borra.
 */
class ServicioPostits
{
    /** Tope de notas en pantalla: un tablero con más de esto ya no se lee. */
    public const MAXIMO_EN_TABLERO = 100;

    /** @return Collection<int, Postit> Post-its vigentes que ve la persona, del más nuevo al más viejo. */
    public function tablero(Comedor $comedor, Usuario $usuario, bool $esAdmin): Collection
    {
        $consulta = $comedor->postits()
            ->with(['autor', 'rolDestino'])
            ->whereNull('archivado_at')
            ->where(fn ($q) => $q->whereNull('vence_el')->orWhere('vence_el', '>=', today()->toDateString()));

        if (! $esAdmin) {
            $misRoles = $usuario->membresiaEn($comedor)?->roles->pluck('id')->all() ?? [];
            $consulta->where(fn ($q) => $q->whereNull('rol_destino_id')
                ->orWhereIn('rol_destino_id', $misRoles)
                ->orWhere('autor_id', $usuario->id));
        }

        return $consulta->latest('id')->limit(self::MAXIMO_EN_TABLERO)->get();
    }

    /** Cuántos post-its vigentes ve la persona (para la tarjeta del tablero de inicio). */
    public function cantidadVigente(Comedor $comedor, Usuario $usuario, bool $esAdmin): int
    {
        return $this->tablero($comedor, $usuario, $esAdmin)->count();
    }

    /**
     * Pega un post-it nuevo (CU-26 pasos 3 a 5).
     *
     * @param  array{texto: string, color?: ?string, rol_destino?: ?string, vence_el?: ?string}  $datos
     */
    public function pegar(Comedor $comedor, Usuario $autor, array $datos): Postit
    {
        $texto = trim($datos['texto'] ?? '');
        if ($texto === '') {
            throw new ErrorDeNegocio('texto_vacio', 'Escribí el texto del post-it.', 422, 'texto');
        }

        $venceEl = $datos['vence_el'] ?? null;
        if ($venceEl !== null && $venceEl < today()->toDateString()) {
            throw new ErrorDeNegocio('vence_en_el_pasado', '"Mostrar hasta" no puede ser un día que ya pasó.', 422, 'vence_el');
        }

        $rol = ! empty($datos['rol_destino']) ? Rol::deCodigo(CodigoRol::from($datos['rol_destino'])) : null;

        return Postit::create([
            'comedor_id' => $comedor->id,
            'autor_id' => $autor->id,
            'texto' => $texto,
            'color' => $datos['color'] ?? ColorPostit::Amarillo->value,
            'rol_destino_id' => $rol?->id,
            'vence_el' => $venceEl,
        ])->load(['autor', 'rolDestino']);
    }

    /** ¿Puede esta persona sacar el post-it del tablero? El autor o el Administrador. */
    public function puedeArchivar(Postit $postit, Usuario $usuario, bool $esAdmin): bool
    {
        return $esAdmin || $postit->autor_id === $usuario->id;
    }

    /**
     * Saca el post-it del tablero (CU-26 FA1). Si ya estaba archivado no hace
     * nada (dos personas pueden tocar "Sacar" a la vez: no es un error).
     */
    public function archivar(Postit $postit, Usuario $usuario, bool $esAdmin): void
    {
        if (! $this->puedeArchivar($postit, $usuario, $esAdmin)) {
            throw new ErrorDeNegocio('sin_permiso', 'Solo quien lo escribió o el Administrador lo puede sacar del tablero.', 403);
        }

        // Solo se actualiza si sigue en el tablero: así gana el primero y no se pisa quién lo sacó.
        DB::table('postits')->where('id', $postit->id)->whereNull('archivado_at')
            ->update(['archivado_por' => $usuario->id, 'archivado_at' => now(), 'updated_at' => now()]);
    }
}
