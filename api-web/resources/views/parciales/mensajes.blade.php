{{--
    Mensajes que vienen de la pantalla anterior:
      - session('estado'): confirmación en verde ("Cambios guardados").
      - $errors->first('general'|'codigo'): errores que no son de un campo
        puntual (por ejemplo, una regla de negocio). Los errores de cada
        campo se muestran debajo del campo, con parciales.error.
--}}
@if (session('estado'))
    <div class="aviso ok" role="status">{{ session('estado') }}</div>
@endif
@foreach (['general', 'codigo', 'roles'] as $campo)
    @error($campo)
        <div class="aviso error" role="alert">{{ $message }}</div>
    @enderror
@endforeach
