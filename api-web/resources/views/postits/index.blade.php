{{--
    Tablero de post-its (CU-26). Arriba, el formulario para pegar uno
    (todos menos Solo lectura); abajo, las notas vigentes del más nuevo al
    más viejo, cada una en su color. El texto se escribe con {{ }}, que
    escapa el HTML: un "<script>" se ve como texto y no se ejecuta.
--}}
@extends('layouts.app')

@section('titulo', 'Post-its')

@section('contenido')
    <h1>Post-its</h1>
    <p class="ayuda">Notas cortas para todo el equipo o para un rol. Quedan a la vista hasta que alguien las saca o pasa la fecha de "mostrar hasta".</p>

    @can('pegar_postits', $comedor)
        <form method="POST" action="{{ route('comedores.postits.store', $comedor) }}" class="tarjeta formulario-postit">
            @csrf
            <label for="texto">Nuevo post-it</label>
            <textarea id="texto" name="texto" rows="3" maxlength="300" required
                      placeholder="El jueves viene el camión de la donación">{{ old('texto', $textoInicial) }}</textarea>
            @include('parciales.error', ['campo' => 'texto'])

            <div class="fila">
                <div>
                    <label>Color</label>
                    <div class="colores-postit">
                        @foreach ($colores as $color)
                            <label class="color-postit {{ $color->value }}" title="{{ $color->nombre() }}">
                                <input type="radio" name="color" value="{{ $color->value }}" @checked(old('color', 'amarillo') === $color->value)>
                                <span class="visualmente-oculto">{{ $color->nombre() }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label for="rol_destino">Para quién</label>
                    <select id="rol_destino" name="rol_destino">
                        <option value="">Todo el comedor</option>
                        @foreach ($roles as $rol)
                            <option value="{{ $rol->value }}" @selected(old('rol_destino') === $rol->value)>{{ $rol->nombre() }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="vence_el">Mostrar hasta (opcional)</label>
                    <input type="date" id="vence_el" name="vence_el" min="{{ today()->toDateString() }}" value="{{ old('vence_el') }}">
                    @include('parciales.error', ['campo' => 'vence_el'])
                </div>
            </div>
            <div class="acciones"><button type="submit">Pegar</button></div>
        </form>
    @endcan

    <div class="tablero-postits">
        @forelse ($postits as $postit)
            <article class="postit {{ $postit->color->value }}">
                <p class="texto-postit">{{ $postit->texto }}</p>
                <p class="pie-postit">
                    {{ $postit->autor->nombreCompleto() }} · {{ $postit->created_at->format('d/m H:i') }}
                    @if ($postit->rolDestino)
                        <br>Para: {{ $postit->rolDestino->codigo->nombre() }}
                    @endif
                    @if ($postit->vence_el)
                        <br>Hasta el {{ $postit->vence_el->format('d/m') }}
                    @endif
                </p>
                @if (app(\App\Servicios\ServicioPostits::class)->puedeArchivar($postit, auth()->user(), $esAdmin))
                    <form method="POST" action="{{ route('comedores.postits.destroy', [$comedor, $postit]) }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="enlace">Sacar del tablero</button>
                    </form>
                @endif
            </article>
        @empty
            <p class="ayuda">No hay post-its pegados.</p>
        @endforelse
    </div>
@endsection
