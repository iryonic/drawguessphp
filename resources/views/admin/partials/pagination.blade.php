@if ($paginator->hasPages())
    <nav role="navigation" aria-label="Pagination Navigation" class="flex flex-col sm:flex-row items-center justify-between gap-3 pt-2">
        <div class="font-mono text-xs text-gray-600 font-semibold">
            Showing <span class="text-ink font-bold">{{ $paginator->firstItem() ?? 0 }}</span>
            to <span class="text-ink font-bold">{{ $paginator->lastItem() ?? 0 }}</span>
            of <span class="text-ink font-bold">{{ $paginator->total() }}</span> results
        </div>

        <div class="flex flex-wrap items-center gap-1.5">
            @if ($paginator->onFirstPage())
                <span class="px-3 py-1.5 text-xs font-bold rounded-lg border-2 border-gray-300 bg-gray-100 text-gray-400 cursor-not-allowed">
                    &laquo; Prev
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
                   class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold">
                    &laquo; Prev
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="px-2 py-1 text-xs font-bold text-gray-500">{{ $element }}</span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span aria-current="page"
                                  class="px-3 py-1.5 text-xs font-black rounded-lg border-2 border-ink bg-pop-yellow shadow-[2px_2px_0_#1e1e1e]">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}"
                               class="px-3 py-1.5 text-xs font-bold rounded-lg border-2 border-ink bg-white hover:bg-pop-blue/40 transition-colors">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" rel="next"
                   class="studio-btn bg-white hover:bg-pop-blue px-3 py-1.5 text-xs font-bold">
                    Next &raquo;
                </a>
            @else
                <span class="px-3 py-1.5 text-xs font-bold rounded-lg border-2 border-gray-300 bg-gray-100 text-gray-400 cursor-not-allowed">
                    Next &raquo;
                </span>
            @endif
        </div>
    </nav>
@endif
