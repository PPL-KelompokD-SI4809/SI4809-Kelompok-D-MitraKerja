@if ($paginator->hasPages())
    @php
        $control = 'inline-flex h-10 min-w-10 items-center justify-center rounded-xl border px-2 text-sm font-semibold';
        $link = $control.' border-[#C9D9F1] bg-white text-[#0055DF] transition-colors hover:bg-[#F5F9FF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0055DF]';
        $disabled = $control.' border-[#D9E5F7] bg-[#F5F9FF] text-slate-400';
        $first = $paginator->firstItem();
        $last = $paginator->lastItem();
    @endphp

    <nav aria-label="Halaman hasil pencarian lowongan" class="mt-6 flex flex-wrap items-center justify-between gap-4">
        @if ($first !== null)
            <p class="text-sm text-[#40547A]">Menampilkan {{ $first === $last ? $first : $first.'–'.$last }} dari {{ $paginator->total() }} lowongan</p>
        @endif

        <ul class="flex flex-wrap items-center gap-1.5">
            <li>
                @if ($paginator->onFirstPage())
                    <span aria-label="Halaman sebelumnya" aria-disabled="true" class="{{ $disabled }}">@include('partials.chevron-left')</span>
                @else
                    <a href="{{ $paginator->previousPageUrl() }}" rel="prev" aria-label="Halaman sebelumnya" class="{{ $link }}">@include('partials.chevron-left')</a>
                @endif
            </li>

            @foreach ($elements as $element)
                @if (is_string($element))
                    <li aria-hidden="true" class="px-1.5 text-sm text-[#40547A]">{{ $element }}</li>
                @else
                    @foreach ($element as $page => $url)
                        <li>
                            @if ($page === $paginator->currentPage())
                                <span aria-current="page" aria-label="Halaman {{ $page }}" class="{{ $control }} border-[#0055DF] bg-[#0055DF] text-white">{{ $page }}</span>
                            @else
                                <a href="{{ $url }}" aria-label="Halaman {{ $page }}" class="{{ $link }}">{{ $page }}</a>
                            @endif
                        </li>
                    @endforeach
                @endif
            @endforeach

            <li>
                @if ($paginator->hasMorePages())
                    <a href="{{ $paginator->nextPageUrl() }}" rel="next" aria-label="Halaman berikutnya" class="{{ $link }}">@include('partials.chevron-right')</a>
                @else
                    <span aria-label="Halaman berikutnya" aria-disabled="true" class="{{ $disabled }}">@include('partials.chevron-right')</span>
                @endif
            </li>
        </ul>
    </nav>
@endif
