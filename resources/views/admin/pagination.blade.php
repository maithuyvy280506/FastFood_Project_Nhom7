@if ($paginator->hasPages())
    <nav class="admin-page-links" role="navigation" aria-label="Phân trang danh sách">
        <ul class="admin-page-list">
            @if ($paginator->onFirstPage())
                <li><span class="admin-page-link is-disabled" aria-disabled="true" aria-label="Trang trước">&lsaquo;</span></li>
            @else
                <li><a class="admin-page-link" href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Trang trước">&lsaquo;</a></li>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li><span class="admin-page-ellipsis" aria-hidden="true">{{ $element }}</span></li>
                @elseif (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <li><span class="admin-page-link is-current" aria-current="page">{{ $page }}</span></li>
                        @else
                            <li><a class="admin-page-link" href="{{ $url }}" aria-label="Đến trang {{ $page }}">{{ $page }}</a></li>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <li><a class="admin-page-link" href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Trang sau">&rsaquo;</a></li>
            @else
                <li><span class="admin-page-link is-disabled" aria-disabled="true" aria-label="Trang sau">&rsaquo;</span></li>
            @endif
        </ul>
    </nav>
@endif
