@if ($rows->hasPages())
    <nav aria-label="Pages" class="mt-4 flex flex-wrap items-center justify-between gap-3">
        @if ($rows->previousPageUrl())<a class="btn btn-line" href="{{ $rows->previousPageUrl() }}">Précédent</a>@else<span></span>@endif
        <span class="text-sm">Page {{ $rows->currentPage() }} sur {{ $rows->lastPage() }}</span>
        @if ($rows->nextPageUrl())<a class="btn btn-line" href="{{ $rows->nextPageUrl() }}">Suivant</a>@else<span></span>@endif
    </nav>
@endif
