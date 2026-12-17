{{-- W-01 Ingresar (CU-10). --}}
@extends('layouts.acceso')

@section('titulo', 'Ingresar')

@section('contenido')
    <form method="POST" action="{{ route('login') }}">
        @csrf
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
        @include('parciales.error', ['campo' => 'email'])

        <label for="password">Contraseña</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">
        @include('parciales.error', ['campo' => 'password'])

        <label class="casilla"><input type="checkbox" name="recordarme" value="1"> Recordarme en esta computadora</label>

        <button type="submit" style="width:100%">Ingresar</button>
    </form>

    @include('parciales.google', ['texto' => 'signin_with'])

    <p><a href="{{ route('password.request') }}">Me olvidé la contraseña</a></p>
    <p>¿No tenés cuenta? <a href="{{ route('registro') }}">Registrate</a></p>

    {{-- Si el error fue "email sin verificar", se ofrece reenviar el mail. --}}
    @if ($errors->has('email') && str_contains($errors->first('email'), 'activaste'))
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <input type="hidden" name="email" value="{{ old('email') }}">
            <button type="submit" class="secundario">Reenviar el mail de activación</button>
        </form>
    @endif
@endsection
