<div class="pagination material-pagination">
    <span>Showing {{ $paginator->firstItem() ?? 0 }}–{{ $paginator->lastItem() ?? 0 }} of {{ $paginator->total() }}</span>
    @if($paginator->hasPages())
    <nav class="material-page-links" aria-label="{{ $label }}">
        @if($paginator->onFirstPage())<span aria-disabled="true">Previous</span>@else<a href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>@endif
        @php
            $visiblePages = collect([1, $paginator->lastPage()])->merge(range(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)))->unique()->sort()->values();
            $previousPage = 0;
        @endphp
        @foreach($visiblePages as $page)
            @if($previousPage && $page > $previousPage + 1)<span aria-hidden="true">&hellip;</span>@endif
            @if($page === $paginator->currentPage())
                <span class="current-page" aria-current="page" aria-label="Page {{ $page }}">{{ $page }}</span>
            @else
                <a href="{{ $paginator->url($page) }}" aria-label="Go to page {{ $page }}">{{ $page }}</a>
            @endif
            @php $previousPage = $page; @endphp
        @endforeach
        @if($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>@else<span aria-disabled="true">Next</span>@endif
    </nav>
    @endif
</div>
