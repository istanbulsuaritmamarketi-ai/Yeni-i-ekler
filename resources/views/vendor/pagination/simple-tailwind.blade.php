@if ($paginator->hasPages())
    <nav role="navigation" aria-label="{{ __('Pagination Navigation') }}" class="flex items-center justify-between gap-2">
        @if ($paginator->onFirstPage())
            <span class="inline-flex items-center justify-center px-4 py-2 text-xs font-extrabold text-slate-500 bg-slate-50 border border-slate-200 rounded-full cursor-not-allowed select-none">
                {!! __('pagination.previous') !!}
            </span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev"
               class="inline-flex items-center justify-center px-4 py-2 text-xs font-extrabold text-slate-800 bg-white border border-slate-200 rounded-full hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 shadow-2xs transition">
                {!! __('pagination.previous') !!}
            </a>
        @endif

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next"
               class="inline-flex items-center justify-center px-4 py-2 text-xs font-extrabold text-slate-800 bg-white border border-slate-200 rounded-full hover:bg-rose-50 hover:text-rose-700 hover:border-rose-300 shadow-2xs transition">
                {!! __('pagination.next') !!}
            </a>
        @else
            <span class="inline-flex items-center justify-center px-4 py-2 text-xs font-extrabold text-slate-500 bg-slate-50 border border-slate-200 rounded-full cursor-not-allowed select-none">
                {!! __('pagination.next') !!}
            </span>
        @endif
    </nav>
@endif
