@if ($paginator->hasPages() || $paginator->total() > 0)
<div class="pager">
    <span>
        @if ($paginator->total())
            {{ number_format($paginator->firstItem(), 0, ',', '.') }}–{{ number_format($paginator->lastItem(), 0, ',', '.') }} de {{ number_format($paginator->total(), 0, ',', '.') }}
        @endif
    </span>
    @if ($paginator->hasPages())
    <div class="pager-links">
        @if ($paginator->onFirstPage())
            <span class="disabled"><x-icon name="chevron-left" width="14" /></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Anterior"><x-icon name="chevron-left" width="14" /></a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="disabled">…</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="current">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Próxima"><x-icon name="chevron-right" width="14" /></a>
        @else
            <span class="disabled"><x-icon name="chevron-right" width="14" /></span>
        @endif
    </div>
    @endif
</div>
@endif
