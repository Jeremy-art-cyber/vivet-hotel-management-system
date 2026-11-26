@if ($paginator->hasPages())
  <nav class="pager" aria-label="Pagination">
    @if ($paginator->onFirstPage())
      <span class="disabled">‹ Prev</span>
    @else
      <a href="{{ $paginator->previousPageUrl() }}" rel="prev">‹ Prev</a>
    @endif
    <span class="pager-info">Page {{ $paginator->currentPage() }} of {{ $paginator->lastPage() }} · {{ $paginator->total() }} records</span>
    @if ($paginator->hasMorePages())
      <a href="{{ $paginator->nextPageUrl() }}" rel="next">Next ›</a>
    @else
      <span class="disabled">Next ›</span>
    @endif
  </nav>
@endif
