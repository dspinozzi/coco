{{--
    Botón "Ingresar con Google" (CU-31), compartido por Ingresar y Registro.
    Solo aparece si el servidor tiene GOOGLE_CLIENT_ID en el .env.
    Parámetro $texto: "signin_with" (Acceder con Google) o "signup_with"
    (Registrarse con Google); el script de Google lo traduce solo.
--}}
@if (\App\Servicios\ServicioGoogle::estaConfigurado())
    <div class="separador-o"><span>o</span></div>

    <div id="g_id_onload"
         data-client_id="{{ config('services.google.client_id') }}"
         data-callback="cocoIngresarConGoogle"
         data-auto_prompt="false"></div>
    <div class="boton-google">
        <div class="g_id_signin" data-type="standard" data-shape="pill" data-theme="outline"
             data-size="large" data-text="{{ $texto ?? 'signin_with' }}" data-locale="es" data-width="300"></div>
    </div>

    <form id="formulario-google" method="POST" action="{{ route('login.google') }}" hidden>
        @csrf
        <input type="hidden" name="credential">
    </form>

    {{-- Primero nuestra función y después el script de Google, que la llama. --}}
    <script src="{{ asset('js/google.js') }}"></script>
    <script src="https://accounts.google.com/gsi/client" async></script>
@endif
