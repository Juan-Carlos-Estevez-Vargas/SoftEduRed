@if ($paginator->hasPages())
    <nav class="paginas" aria-label="Páginas">
        @if ($paginator->onFirstPage())
            <span aria-disabled="true">« Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">« Anterior</a>
        @endif
        <span>Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente »</a>
        @else
            <span aria-disabled="true">Siguiente »</span>
        @endif
    </nav>
@endif
