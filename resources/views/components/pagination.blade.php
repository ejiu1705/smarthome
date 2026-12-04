@if ($paginator->hasPages())
<nav class="sh-pagination" role="navigation" aria-label="Navigasi halaman">
    @if ($paginator->onFirstPage())
        <span class="sh-page-btn disabled" aria-disabled="true">← Sebelumnya</span>
    @else
        <a class="sh-page-btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">← Sebelumnya</a>
    @endif

    <span class="sh-page-info">Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}</span>

    @if ($paginator->hasMorePages())
        <a class="sh-page-btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya →</a>
    @else
        <span class="sh-page-btn disabled" aria-disabled="true">Berikutnya →</span>
    @endif
</nav>
@endif
