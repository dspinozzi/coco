{{-- Paginado simple en español: "Anterior · Página 2 de 5 · Siguiente". --}}
@if ($paginator->hasPages())
    <nav class="fila" style="justify-content:space-between;margin-top:1rem" aria-label="Páginas">
        <div class="angosto">
            @if (! $paginator->onFirstPage())
                <a href="{{ $paginator->previousPageUrl() }}">← Anterior</a>
            @endif
        </div>
        <div class="angosto ayuda">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</div>
        <div class="angosto">
            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}">Siguiente →</a>
            @endif
        </div>
    </nav>
@endif
