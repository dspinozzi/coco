{{-- Error de un campo. Uso: @include('parciales.error', ['campo' => 'email']) --}}
@error($campo)
    <div class="error-campo">{{ $message }}</div>
@enderror
