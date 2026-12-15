<?php

namespace App\Http\Controllers\Web;

use App\Excepciones\ErrorDeNegocio;
use App\Http\Controllers\Controller;
use App\Models\Invitacion;
use App\Servicios\ServicioComedores;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Unirse a un comedor con un código (CU-15). El link del mail de invitación
 * lleva a /unirse/{codigo}: si la persona no inició sesión, Laravel la manda
 * a ingresar (o registrarse) y después la trae de vuelta acá.
 */
class UnirseController extends Controller
{
    public function __construct(private ServicioComedores $comedores) {}

    /** Paso 3: mostrar a qué comedor y con qué rol invita, antes de aceptar. */
    public function mostrar(string $codigo): View|RedirectResponse
    {
        try {
            $invitacion = $this->comedores->buscarInvitacionVigente($codigo);
        } catch (ErrorDeNegocio $e) {
            return redirect()->route('comedores.index')->withErrors(['codigo' => $e->getMessage()]);
        }

        return view('comedores.unirse', ['invitacion' => $invitacion]);
    }

    /** El formulario "Unirme con código" de W-02 manda acá el texto escrito. */
    public function buscar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['codigo' => ['required', 'string', 'max:20']]);

        return redirect()->route('unirse', ['codigo' => Invitacion::normalizarCodigo($datos['codigo'])]);
    }

    public function aceptar(Request $request, string $codigo): RedirectResponse
    {
        try {
            $membresia = $this->comedores->aceptar($codigo, $request->user());
        } catch (ErrorDeNegocio $e) {
            return redirect()->route('comedores.index')->withErrors(['codigo' => $e->getMessage()]);
        }

        return redirect()->route('comedores.tablero', $membresia->comedor)
            ->with('estado', "Ya sos parte de {$membresia->comedor->nombre}.");
    }
}
