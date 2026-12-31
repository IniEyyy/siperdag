@if ($paginator->hasPages())
    <span class="muted">Halaman {{ $paginator->currentPage() }}@if (method_exists($paginator, 'lastPage')) dari {{ $paginator->lastPage() }} ({{ number_format($paginator->total(), 0, ',', '.') }} data)@endif</span>
    @if ($paginator->onFirstPage())<span>Sebelumnya</span>@else<a href="{{ $paginator->previousPageUrl() }}">Sebelumnya</a>@endif
    @if (method_exists($paginator, 'lastPage'))
        @foreach ($elements as $element)
            @if (is_string($element))<span>{{ $element }}</span>@endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())<span class="current">{{ $page }}</span>@else<a href="{{ $url }}">{{ $page }}</a>@endif
                @endforeach
            @endif
        @endforeach
    @endif
    @if ($paginator->hasMorePages())<a href="{{ $paginator->nextPageUrl() }}">Berikutnya</a>@else<span>Berikutnya</span>@endif
@endif
