@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination" class="mt-6 flex flex-wrap items-center justify-between gap-3">
        <p class="text-xs text-slate-500">
            Showing <span class="text-slate-300">{{ $paginator->firstItem() }}</span>
            to <span class="text-slate-300">{{ $paginator->lastItem() }}</span>
            of <span class="text-slate-300">{{ $paginator->total() }}</span>
        </p>

        <div class="flex flex-wrap items-center gap-1">
            @if ($paginator->onFirstPage())
                <span class="btn-secondary btn-xs cursor-not-allowed opacity-50">Previous</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn-secondary btn-xs" rel="prev">Previous</a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 text-xs text-slate-600">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="btn btn-xs bg-indigo-500 text-white">{{ $page }}</span>
                        @else
                            <a href="{{ $url }}" class="btn-secondary btn-xs">{{ $page }}</a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn-secondary btn-xs" rel="next">Next</a>
            @else
                <span class="btn-secondary btn-xs cursor-not-allowed opacity-50">Next</span>
            @endif
        </div>
    </nav>
@endif
