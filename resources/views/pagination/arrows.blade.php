@php
    $first = $paginator->firstItem() ?? 0;
    $last = $paginator->lastItem() ?? 0;
    $total = method_exists($paginator, 'total') ? $paginator->total() : null;
@endphp
<nav class="pagination-arrows" role="navigation" aria-label="Pagination navigation">
    <span class="pagination-arrows__overview">Showing {{ $first }} to {{ $last }}@if ($total !== null) of {{ $total }}@endif results</span>
    <span class="pagination-arrows__controls">
        @if ($paginator->onFirstPage())
            <span class="pagination-arrows__button is-disabled" aria-disabled="true" aria-label="Previous page" title="Previous page">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m12.5 4.5-5.5 5.5 5.5 5.5" /></svg>
            </span>
        @else
            <a class="pagination-arrows__button" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Previous page" title="Previous page">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m12.5 4.5-5.5 5.5 5.5 5.5" /></svg>
            </a>
        @endif
        @if ($paginator->hasMorePages())
            <a class="pagination-arrows__button" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Next page" title="Next page">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m7.5 4.5 5.5 5.5-5.5 5.5" /></svg>
            </a>
        @else
            <span class="pagination-arrows__button is-disabled" aria-disabled="true" aria-label="Next page" title="Next page">
                <svg viewBox="0 0 20 20" aria-hidden="true"><path d="m7.5 4.5 5.5 5.5-5.5 5.5" /></svg>
            </span>
        @endif
    </span>
</nav>
<style>
    .pagination-arrows{display:flex;align-items:center;justify-content:space-between;gap:1rem;width:100%;font-size:.875rem;color:#52525b}
    .pagination-arrows__controls{display:inline-flex;align-items:center;gap:.4rem}
    .pagination-arrows__button{display:grid;width:2.5rem;height:2.5rem;place-items:center;border:1px solid #d4d4d8;border-radius:.6rem;background:#fff;color:#27272a;text-decoration:none;transition:background-color .15s,border-color .15s}
    .pagination-arrows__button:hover{border-color:#93c5fd;background:#eff6ff}
    .pagination-arrows__button.is-disabled{cursor:not-allowed;color:#a1a1aa;background:#f4f4f5}
    .pagination-arrows__button svg{width:1.15rem;height:1.15rem;fill:none;stroke:currentColor;stroke-linecap:round;stroke-linejoin:round;stroke-width:1.8}
    @media(prefers-color-scheme:dark){.pagination-arrows{color:#d4d4d8}.pagination-arrows__button{border-color:#52525b;background:#27272a;color:#f4f4f5}.pagination-arrows__button.is-disabled{background:#18181b;color:#71717a}}
</style>
