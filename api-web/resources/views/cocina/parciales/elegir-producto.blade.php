{{--
    Lista para elegir un producto en "Usé otro" o "Agregar" (W-11).
    Recibe: $nombre (name del campo), $campoId (id), $elegido (id o null) y
    $candidatos (productos activos del comedor que la receta no tiene).
    En el resumen se muestra solo el elegido, sin poder cambiarlo, y viaja
    en un campo oculto (un <select> deshabilitado no se envía).
--}}
@if ($resumen)
    <input type="hidden" name="{{ $nombre }}" value="{{ $elegido }}">
    <strong>{{ $elegido ? $candidatos[$elegido]->nombre : '' }}</strong>
@else
    <select id="{{ $campoId }}" name="{{ $nombre }}">
        <option value="">Elegí un producto…</option>
        @foreach ($candidatos as $producto)
            <option value="{{ $producto->id }}" @selected($elegido === $producto->id)>{{ $producto->nombre }} (hay {{ $producto->stockParaMostrar() }})</option>
        @endforeach
    </select>
@endif
