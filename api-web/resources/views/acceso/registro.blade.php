{{-- W-01 Registrarse (CU-09). --}}
@extends('layouts.acceso')

@section('titulo', 'Registrarse')

@section('contenido')
    <form method="POST" action="{{ route('registro') }}">
        @csrf
        <div class="fila">
            <div>
                <label for="nombre">Nombre</label>
                <input type="text" id="nombre" name="nombre" value="{{ old('nombre') }}" required maxlength="80" autofocus>
                @include('parciales.error', ['campo' => 'nombre'])
            </div>
            <div>
                <label for="apellido">Apellido</label>
                <input type="text" id="apellido" name="apellido" value="{{ old('apellido') }}" required maxlength="80">
                @include('parciales.error', ['campo' => 'apellido'])
            </div>
        </div>

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="150" autocomplete="username">
        @include('parciales.error', ['campo' => 'email'])

        <label for="celular">Celular (opcional)</label>
        <input type="text" id="celular" name="celular" value="{{ old('celular') }}" maxlength="30">
        @include('parciales.error', ['campo' => 'celular'])

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required autocomplete="new-password">
        <div class="ayuda">Mínimo 8 caracteres, con mayúscula, minúscula, número y símbolo (por ejemplo: Olla#2027).</div>
        @include('parciales.error', ['campo' => 'password'])

        <label for="password_confirmation">Repetí la contraseña</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">

        <button type="submit" style="width:100%">Crear cuenta</button>
    </form>

    @include('parciales.google', ['texto' => 'signup_with'])

    <p>¿Ya tenés cuenta? <a href="{{ route('login') }}">Ingresá</a></p>
@endsection
