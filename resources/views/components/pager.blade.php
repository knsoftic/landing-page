@props(['items'])
@if ($items->hasPages())
    <nav class="pager" aria-label="Pages">
        @if ($items->previousPageUrl())<a class="button button--quiet" href="{{ $items->previousPageUrl() }}">Previous</a>@endif
        <span>Page {{ $items->currentPage() }} of {{ $items->lastPage() }}</span>
        @if ($items->nextPageUrl())<a class="button button--quiet" href="{{ $items->nextPageUrl() }}">Next</a>@endif
    </nav>
@endif
