{{-- Vienkārša lapošana bez JavaScript. --}}
@if ($paginator->hasPages())
    <nav class="pagination">
        @if ($paginator->onFirstPage())
            <span class="muted">&larr; Iepriekšējā</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}">&larr; Iepriekšējā</a>
        @endif

        <span>Lapa {{ $paginator->currentPage() }} no {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}">Nākamā &rarr;</a>
        @else
            <span class="muted">Nākamā &rarr;</span>
        @endif
    </nav>
@endif
