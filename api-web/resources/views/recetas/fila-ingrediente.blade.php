{{-- Una fila de ingrediente del formulario de recetas (ver recetas/formulario). --}}
<div class="fila ingrediente" style="margin-bottom:.5rem">
    <div style="position:relative">
        <label>Producto</label>
        <input type="text" class="buscar-producto" name="ingredientes[{{ $n }}][etiqueta]" value="{{ $fila['etiqueta'] ?? '' }}" autocomplete="off" placeholder="Ej.: lent">
        <input type="hidden" class="producto-id" name="ingredientes[{{ $n }}][producto_id]" value="{{ $fila['producto_id'] ?? '' }}">
        <input type="hidden" class="unidad-oculta" name="ingredientes[{{ $n }}][unidad]" value="{{ $fila['unidad'] ?? '' }}">
        <ul class="opciones" hidden></ul>
        @if (is_int($n))
            @include('parciales.error', ['campo' => "ingredientes.$n.producto_id"])
        @endif
    </div>
    <div class="angosto" style="max-width:9rem">
        <label>Cantidad</label>
        <input type="text" inputmode="decimal" name="ingredientes[{{ $n }}][cantidad]" value="{{ $fila['cantidad'] ?? '' }}">
        @if (is_int($n))
            @include('parciales.error', ['campo' => "ingredientes.$n.cantidad"])
        @endif
    </div>
    <div class="angosto unidad" style="min-width:3rem;padding-bottom:.6rem">{{ $fila['unidad'] ?? '' }}</div>
    <div class="angosto"><button type="button" class="secundario quitar-ingrediente" title="Quitar ingrediente" aria-label="Quitar ingrediente">✕</button></div>
</div>
