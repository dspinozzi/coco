{{-- W-01 Recuperar contraseña, paso 1: pedir el link (CU-11). --}}
@extends('layouts.acceso')

@section('titulo', 'Recuperar contraseña')

@section('contenido')
    <p>Escribí tu email y te mandamos un link para elegir una contraseña nueva.</p>
    <form method="POST" action="{{ route('password.email') }}">
        @csrf
        <label for="email">Email</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus>
        @include('parciales.error', ['campo' => 'email'])
        <button type="submit" style="width:100%">Mandarme el link</button>
    </form>
    <p><a href="{{ route('login') }}">Volver a ingresar</a></p>
@endsection
