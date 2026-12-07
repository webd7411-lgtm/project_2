@if ($paginator->hasPages())
    <nav class="shop-pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="page-arrow disabled"><i class="bi bi-arrow-left"></i></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="page-arrow" rel="prev"><i class="bi bi-arrow-left"></i></a>
        @endif

        <div class="page-numbers">
            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="page-dots">{{ $element }}</span>
                @endif
                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="page-number active">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="page-number">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach
        </div>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="page-arrow" rel="next"><i class="bi bi-arrow-right"></i></a>
        @else
            <span class="page-arrow disabled"><i class="bi bi-arrow-right"></i></span>
        @endif
    </nav>
@endif
