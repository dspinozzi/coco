<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Usuario;
use App\Servicios\ServicioPerfil;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\Rules\Password as ReglaContrasena;
use Illuminate\View\View;

/**
 * Recuperar la contraseña (CU-11). Usa el "password broker" de Laravel, que
 * guarda un token temporal en password_reset_tokens (vence a los 60 minutos)
 * y lo manda por mail. Tanto la app como la web mandan a esta pantalla.
 */
class ContrasenaController extends Controller
{
    public function formularioOlvido(): View
    {
        return view('acceso.olvide');
    }

    /** Mismo mensaje exista o no el email (SEG-05). */
    public function enviarLink(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email']]);
        Password::sendResetLink(['email' => mb_strtolower(trim($datos['email']))]);

        return back()->with('estado', 'Si el email está registrado, te llega un link para elegir otra contraseña.');
    }

    public function formularioNueva(Request $request, string $token): View
    {
        return view('acceso.nueva-contrasena', ['token' => $token, 'email' => $request->query('email')]);
    }

    public function guardarNueva(Request $request, ServicioPerfil $perfil): RedirectResponse
    {
        $datos = $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', ReglaContrasena::defaults()],
        ]);

        $estado = Password::reset($datos, function (Usuario $usuario, string $password) use ($perfil) {
            $perfil->cambiarContrasena($usuario, $password);
            // Quien recupera la contraseña demostró que maneja el email, así
            // que también se le desbloquea la cuenta y se cierran las
            // sesiones de la app (por si alguien más la conocía).
            $usuario->reiniciarIntentos();
            $usuario->tokens()->delete();
        });

        if ($estado !== Password::PASSWORD_RESET) {
            return back()->withInput($request->only('email'))
                ->withErrors(['email' => 'El link no es válido o venció. Pedí uno nuevo.']);
        }

        return redirect()->route('login')->with('estado', 'Listo, ya podés ingresar con tu contraseña nueva.');
    }
}
