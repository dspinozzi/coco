<?php

namespace App\Http\Controllers\Web;

use App\Autorizacion\Permiso;
use App\Enums\CodigoRol;
use App\Http\Controllers\Controller;
use App\Http\Requests\InvitacionRequest;
use App\Http\Requests\RolesRequest;
use App\Models\Comedor;
use App\Models\Invitacion;
use App\Models\Membresia;
use App\Servicios\ServicioComedores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/** W-05: colaboradores, roles e invitaciones (CU-14, CU-16). Solo ADMIN. */
class ColaboradorController extends Controller
{
    public function __construct(private ServicioComedores $comedores) {}

    public function index(Comedor $comedor): View
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);

        return view('comedores.colaboradores', [
            'comedor' => $comedor,
            'miembros' => $comedor->membresiasActivas()->with(['usuario', 'roles'])->get()
                ->sortBy(fn (Membresia $m) => mb_strtolower($m->usuario->nombreCompleto())),
            'invitaciones' => $comedor->invitaciones()->vigentes()->with('rolInicial')->latest()->get(),
            'roles' => CodigoRol::cases(),
        ]);
    }

    public function invitar(InvitacionRequest $request, Comedor $comedor): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $invitacion = $this->comedores->invitar(
            $comedor, $request->user(), CodigoRol::from($request->validated('rol')), $request->validated('email'),
        );

        $mensaje = "Invitación creada. Código: {$invitacion->codigoLegible()} (vale 24 horas).";
        if ($invitacion->email) {
            $mensaje .= " También se la mandamos a {$invitacion->email}.";
        }

        return back()->with('estado', $mensaje);
    }

    public function anular(Comedor $comedor, Invitacion $invitacion): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        $this->comedores->anularInvitacion($invitacion);

        return back()->with('estado', 'Invitación anulada.');
    }

    public function cambiarRoles(RolesRequest $request, Comedor $comedor, Membresia $membresia): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        abort_unless($membresia->estaActiva(), 404);
        $this->comedores->cambiarRoles($membresia, $request->roles(), $request->user());

        return back()->with('estado', "Roles de {$membresia->usuario->nombreCompleto()} actualizados.");
    }

    public function quitar(Comedor $comedor, Membresia $membresia): RedirectResponse
    {
        Gate::authorize(Permiso::GestionarColaboradores->value, $comedor);
        abort_unless($membresia->estaActiva(), 404);
        $this->comedores->darDeBaja($membresia);

        return back()->with('estado', "{$membresia->usuario->nombreCompleto()} ya no forma parte del comedor.");
    }
}
