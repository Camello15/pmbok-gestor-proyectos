@if ($paginator->hasPages())
    <nav class="mt-4 flex items-center justify-between text-sm" aria-label="Paginación">
        @if ($paginator->onFirstPage())
            <span class="text-slate-500">Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="btn-secondary">Anterior</a>
        @endif
        <span>Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="btn-secondary">Siguiente</a>
        @else
            <span class="text-slate-500">Siguiente</span>
        @endif
    </nav>
@endif
