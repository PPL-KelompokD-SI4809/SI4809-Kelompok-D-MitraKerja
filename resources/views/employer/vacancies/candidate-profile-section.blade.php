@php
    $headingField = array_key_first($fields);
    $preview = $entries->take($sectionKey === 'skills' ? 4 : 2);
    $extraEntries = $entries->slice($preview->count());
@endphp

<section data-profile-section="{{ $sectionKey }}" class="min-w-0 rounded-xl border border-[#E4ECF8] bg-white p-4">
    <h3 class="text-base font-bold">{{ $title }}</h3>
    <ul class="mt-2 divide-y divide-[#E4ECF8]">
        @foreach ($preview as $entry)
            @include('employer.vacancies.candidate-profile-entry')
        @endforeach
    </ul>

    @if ($extraEntries->isNotEmpty())
        <details class="group/entries mt-2">
            <summary class="flex min-h-9 w-fit cursor-pointer list-none items-center gap-2 rounded-sm text-sm font-semibold text-[#0059D4] transition-colors hover:text-[#00449F] focus-visible:outline-2 focus-visible:outline-offset-2 [&::-webkit-details-marker]:hidden">
                <span class="group-open/entries:hidden">Lihat lebih banyak ({{ $extraEntries->count() }})</span>
                <span class="hidden group-open/entries:inline">Tampilkan lebih sedikit</span>
                <span class="sr-only">{{ $title }}</span>
                @include('partials.chevron-right', ['iconClass' => 'rotate-90 transition-transform group-open/entries:-rotate-90 motion-reduce:transition-none'])
            </summary>
            <ul class="mt-2 divide-y divide-[#E4ECF8] border-t border-[#E4ECF8]">
                @foreach ($extraEntries as $entry)
                    @include('employer.vacancies.candidate-profile-entry')
                @endforeach
            </ul>
        </details>
    @endif
</section>
