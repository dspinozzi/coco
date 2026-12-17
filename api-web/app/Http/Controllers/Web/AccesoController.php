<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Http\Requests\RegistroRequest;
use App\Models\Usuario;
use App\Servicios\ServicioAcceso;
use App\Servicios\ServicioGoogle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

/**
 * Pantalla W-01 de la web: ingresar (CU-10), registrarse (CU-09), verificar
 * el email y desbloquear la cuenta (SEG-03).
 *
 * La web usa SESIÓN con cookie (lo normal en un sitio), no tokens. Las reglas
 * de acceso son las mismas que en la API porque las dos llaman a
 * ServicioAcceso.
 */
class AccesoController extends Controller
{
    public function __construct(private ServicioAcceso $acceso) {}

    public function formularioIngreso(): View
    {
        return view('acceso.ingresar');
    }

    public function ingresar(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $usuario = $this->acceso->verificarCredenciales($datos['email'], $datos['password']);

        Auth::login($usuario, $request->boolean('recordarme'));
        // Se cambia el identificador de la sesión para evitar que alguien
        // "fije" una sesión de antemano y la use después (session fixation).
        $request->session()->regenerate();

        return redirect()->intended(route('comedores.index'));
    }

    /**
     * CU-31 en la web. El botón "Ingresar con Google" (script oficial de
     * Google Identity Services) le da al navegador un ID token; public/js/
     * google.js lo pone en un formulario con @csrf y lo manda acá. Así la
     * protección CSRF de Laravel sigue igual que en el resto de los
     * formularios.
     */
    public function ingresarConGoogle(Request $request, ServicioGoogle $google): RedirectResponse
    {
        $datos = $request->validate(['credential' => ['required', 'string', 'max:4096']]);

        $usuario = $this->acceso->ingresarConGoogle($google->verificar($datos['credential']));

        Auth::login($usuario);
        $request->session()->regenerate();

        return redirect()->intended(route('comedores.index'));
    }

    public function salir(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    public function formularioRegistro(): View
    {
        return view('acceso.registro');
    }

    public function registrar(RegistroRequest $request): RedirectResponse
    {
        $usuario = Usuario::create($request->validated());
        $usuario->sendEmailVerificationNotification();

        return redirect()->route('login')->with('estado',
            "Listo, {$usuario->nombre}. Te mandamos un mail a {$usuario->email}: tocá el link para activar la cuenta y después ingresá.");
    }

    /**
     * Link del mail de verificación. Funciona aunque la persona no haya
     * iniciado sesión (por ejemplo, si lo abre en el celular): la firma de la
     * URL ("signed") garantiza que el link lo generó CoCo y no fue alterado,
     * y el hash comprueba que corresponde a ese email.
     */
    public function verificarEmail(int $id, string $hash): RedirectResponse
    {
        $usuario = Usuario::findOrFail($id);
        abort_unless(hash_equals(sha1($usuario->getEmailForVerification()), $hash), 403);

        if (! $usuario->hasVerifiedEmail()) {
            $usuario->markEmailAsVerified();
        }

        return redirect()->route('login')->with('estado', 'Tu email quedó verificado. Ya podés ingresar.');
    }

    /** Reenviar el mail de verificación. El mensaje es igual exista o no la cuenta (SEG-05). */
    public function reenviarVerificacion(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => ['required', 'email']]);
        $usuario = Usuario::where('email', mb_strtolower(trim($datos['email'])))->first();

        if ($usuario && ! $usuario->hasVerifiedEmail()) {
            $usuario->sendEmailVerificationNotification();
        }

        return back()->with('estado', 'Si la cuenta existe y no estaba activada, te volvimos a mandar el mail.');
    }

    /** Link del mail "Tu cuenta se bloqueó" (firmado, vence en 60 minutos). */
    public function desbloquear(Usuario $usuario): RedirectResponse
    {
        $usuario->reiniciarIntentos();

        return redirect()->route('login')->with('estado', 'Tu cuenta quedó desbloqueada. Ya podés ingresar.');
    }
}
