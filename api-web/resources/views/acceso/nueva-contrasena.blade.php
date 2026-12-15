{{-- W-01 Recuperar contraseña, paso 2: elegir la nueva (link del mail). --}}
@extends('layouts.acceso')

@section('titulo', 'Contraseña nueva')

@section('contenido')
    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email', $email) }}" required>
        @include('parciales.error', ['campo' => 'email'])

        <label for="password">Contraseña nueva</label>
        <input type="password" id="password" name="password" required autofocus autocomplete="new-password">
        <div class="ayuda">Mínimo 8 caracteres, con mayúscula, minúscula, número y símbolo.</div>
        @include('parciales.error', ['campo' => 'password'])

        <label for="password_confirmation">Repetí la contraseña</label>
        <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">

        <button type="submit" style="width:100%">Guardar contraseña</button>
    </form>
@endsection
