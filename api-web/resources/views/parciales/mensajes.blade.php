{{--
    Mensajes que vienen de la pantalla anterior:
      - session('estado'): confirmación en verde ("Cambios guardados").
      - session('nota_equipo'): texto para precargar un post-it (CU-06 FA1).
      - $errors->first('general'|'codigo'): errores que no son de un campo
        puntual (por ejemplo, una regla de negocio). Los errores de cada
        campo se muestran debajo del campo, con parciales.error.
--}}
@if (session('estado'))
    <div class="aviso ok" role="status">
        {{ session('estado') }}
        {{-- CU-06 FA1: después de un cambio en la cocina, ofrecer una nota al equipo. --}}
        @if (session('nota_equipo') && isset($comedorActual) && auth()->user()?->can('pegar_postits', $comedorActual))
            <a href="{{ route('comedores.postits.index', ['comedor' => $comedorActual, 'texto' => session('nota_equipo')]) }}">¿Querés dejar una nota al equipo?</a>
        @endif
    </div>
@endif
@foreach (['general', 'codigo', 'roles'] as $campo)
    @error($campo)
        <div class="aviso error" role="alert">{{ $message }}</div>
    @enderror
@endforeach
