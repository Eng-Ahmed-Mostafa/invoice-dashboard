@if ($paginator->hasPages())
    <nav class="pager" aria-label="Pages">
        <p class="pager__info">
            Showing <b>{{ $paginator->firstItem() }}</b>-<b>{{ $paginator->lastItem() }}</b>
            of <b>{{ $paginator->total() }}</b>
        </p>
        <div class="pager__links pagination">
            @if ($paginator->onFirstPage())
                <span class="pager__link is-disabled">Previous</span>
            @else
                <a class="pager__link" href="{{ $paginator->previousPageUrl() }}" rel="prev">Previous</a>
            @endif

            @foreach ($paginator->getUrlRange(max(1, $paginator->currentPage() - 2), min($paginator->lastPage(), $paginator->currentPage() + 2)) as $page => $url)
                @if ($page == $paginator->currentPage())
                    <span class="pager__link is-current" aria-current="page">{{ $page }}</span>
                @else
                    <a class="pager__link" href="{{ $url }}">{{ $page }}</a>
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a class="pager__link" href="{{ $paginator->nextPageUrl() }}" rel="next">Next</a>
            @else
                <span class="pager__link is-disabled">Next</span>
            @endif
        </div>
    </nav>
@else
    @if ($paginator->total() > 0)
        <p class="pager__info">Showing {{ $paginator->count() }} of {{ $paginator->total() }}</p>
    @endif
@endif
