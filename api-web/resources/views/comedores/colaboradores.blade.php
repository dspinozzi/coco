{{--
    W-05 Colaboradores, roles e invitaciones (CU-14, CU-16), solo ADMIN.
    Los roles se combinan con casillas: una persona puede cocinar y además
    llevar el stock. El dueño del comedor siempre conserva Administrador (RN-16).
    El botón "Aplicar" de cada fila arranca gris y se activa recién cuando se
    cambia alguna casilla de esa persona (public/js/colaboradores.js).
--}}
@extends('layouts.app')

@section('titulo', 'Colaboradores')

@section('contenido')
    <h1>Colaboradores de {{ $comedor->nombre }}</h1>

    <div class="tarjeta">
        <table class="tabla-roles">
            <thead>
            <tr>
                <th>Persona</th>
                @foreach ($roles as $rol)
                    <th class="rol" title="{{ $rol->descripcion() }}">{{ $rol->nombre() }}</th>
                @endforeach
                <th></th>
            </tr>
            </thead>
            <tbody>
            @foreach ($miembros as $miembro)
                @php
                    $esDueno = $comedor->esPropietario($miembro->usuario);
                    $tiene = $miembro->codigosDeRol();
                @endphp
                <tr>
                    <td>
                        <strong>{{ $miembro->usuario->nombreCompleto() }}</strong>
                        @if ($esDueno) <span class="etiqueta">Dueño</span> @endif
                        <br><span class="ayuda">{{ $miembro->usuario->email }}</span>
                    </td>
                    @foreach ($roles as $rol)
                        <td class="rol">
                            <input form="roles-{{ $miembro->id }}" type="checkbox" name="roles[]" value="{{ $rol->value }}"
                                   aria-label="{{ $rol->nombre() }} para {{ $miembro->usuario->nombreCompleto() }}"
                                   @checked(in_array($rol->value, $tiene))
                                   @disabled($esDueno && $rol === \App\Enums\CodigoRol::Admin)>
                            {{-- Una casilla deshabilitada no se envía: se manda ADMIN aparte para el dueño. --}}
                            @if ($esDueno && $rol === \App\Enums\CodigoRol::Admin)
                                <input form="roles-{{ $miembro->id }}" type="hidden" name="roles[]" value="ADMIN">
                            @endif
                        </td>
                    @endforeach
                    <td style="white-space:nowrap">
                        <form id="roles-{{ $miembro->id }}" method="POST" action="{{ route('comedores.colaboradores.roles', [$comedor, $miembro]) }}" style="display:inline">
                            @csrf
                            @method('PUT')
                            <button type="submit" class="secundario" style="margin:0" data-aplicar disabled>Aplicar</button>
                        </form>
                        @unless ($esDueno)
                            <form method="POST" action="{{ route('comedores.colaboradores.quitar', [$comedor, $miembro]) }}" style="display:inline"
                                  onsubmit="return confirm('¿Quitar a {{ $miembro->usuario->nombreCompleto() }} del comedor?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="peligro" style="margin:0">Quitar</button>
                            </form>
                        @endunless
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>

    <div class="columnas">
        <div class="tarjeta">
            <h2 style="margin-top:0">Invitar a alguien</h2>
            <p class="ayuda">Se genera un código que vale 24 horas. Si ponés el email, se lo mandamos con un link para unirse.</p>
            <form method="POST" action="{{ route('comedores.invitaciones.store', $comedor) }}">
                @csrf
                <label for="rol">Entra como</label>
                <select id="rol" name="rol" required>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->value }}" @selected(old('rol') === $rol->value)>{{ $rol->nombre() }} – {{ $rol->descripcion() }}</option>
                    @endforeach
                </select>
                @include('parciales.error', ['campo' => 'rol'])

                <label for="email">Email (opcional)</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}" maxlength="150">
                @include('parciales.error', ['campo' => 'email'])

                <button type="submit">Crear invitación</button>
            </form>
        </div>

        <div class="tarjeta">
            <h2 style="margin-top:0">Invitaciones pendientes</h2>
            @forelse ($invitaciones as $invitacion)
                <div style="border-bottom:1px solid var(--borde);padding:.5rem 0">
                    <span class="codigo">{{ $invitacion->codigoLegible() }}</span>
                    <span class="etiqueta">{{ $invitacion->rolInicial->nombre }}</span><br>
                    <span class="ayuda">
                        {{ $invitacion->email ?? 'Sin email' }} · vence {{ $invitacion->vence_at->format('d/m H:i') }}
                    </span>
                    <form method="POST" action="{{ route('comedores.invitaciones.destroy', [$comedor, $invitacion]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="enlace">Anular</button>
                    </form>
                </div>
            @empty
                <p class="ayuda">No hay invitaciones pendientes.</p>
            @endforelse
        </div>
    </div>
@endsection

@push('scripts')
    <script src="{{ asset('js/colaboradores.js') }}" defer></script>
@endpush
