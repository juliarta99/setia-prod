{{-- Param: $page (LengthAwarePaginator) --}}
@if ($page->total() > 0)
<div class="pager">
    <span>{{ \App\Support\Setia::num($page->firstItem()) }}–{{ \App\Support\Setia::num($page->lastItem()) }} dari {{ \App\Support\Setia::num($page->total()) }}</span>
    @if ($page->hasPages())
    <span class="links">
        @if ($page->onFirstPage())<span class="dis">‹</span>@else<a href="{{ $page->previousPageUrl() }}">‹</a>@endif
        @foreach ($page->getUrlRange(max(1, $page->currentPage() - 2), min($page->lastPage(), $page->currentPage() + 2)) as $n => $url)
            @if ($n == $page->currentPage())<span class="cur">{{ $n }}</span>@else<a href="{{ $url }}">{{ $n }}</a>@endif
        @endforeach
        @if ($page->hasMorePages())<a href="{{ $page->nextPageUrl() }}">›</a>@else<span class="dis">›</span>@endif
    </span>
    @endif
</div>
@endif
