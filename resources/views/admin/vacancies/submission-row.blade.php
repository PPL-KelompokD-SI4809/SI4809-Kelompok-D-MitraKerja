@php
    $position = $vacancy->position ?: 'Posisi belum diisi';
    $isReviewed = $reviewed ?? false;
    $workType = $vacancy->workTypeSummary();
    $decisionDate = $isReviewed ? $vacancy->review_decided_at : null;
    $date = $decisionDate ?? $vacancy->updated_at;
    if (isset($reviewTimezone) && $date) {
        $date = $date->copy()->setTimezone($reviewTimezone);
    }
    $detailUrl = route('admin.vacancies.show', array_filter([
        'id' => $vacancy->id,
        'page' => ($listPage ?? 1) > 1 ? $listPage : null,
        'from' => $isReviewed ? 'submissions' : null,
        ...($filters ?? []),
    ]));
@endphp

<article class="flex flex-col gap-4 px-5 py-5 sm:px-7 {{ ($allowApproval ?? false) ? 'lg:flex-row lg:items-center lg:justify-between' : 'sm:flex-row sm:items-center sm:justify-between' }}">
    <div class="min-w-0">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <h3 class="break-words font-semibold">{{ $position }}</h3>
            @include('employer.vacancies.status', ['status' => $vacancy->status])
        </div>
        <p class="mt-2 break-words text-sm text-slate-600">
            {{ $vacancy->employer?->companyProfile?->company_name ?: ($vacancy->employer?->name ?: 'Perusahaan tidak tersedia') }} &middot; {{ $vacancy->location ?: 'Lokasi belum diisi' }}
            @if ($workType) &middot; {{ $workType }} @endif
        </p>
        @if ($date)
            <div class="mt-1 flex flex-wrap items-baseline gap-x-3 gap-y-1 text-xs text-slate-600">
                <p>{{ $decisionDate ? 'Diputuskan' : 'Diperbarui' }}
                    <time datetime="{{ $date->toAtomString() }}">{{ $date->translatedFormat('d M Y, H:i') }}{{ isset($reviewTimezone) ? ' WIB' : '' }}</time>
                </p>
                @if ($isReviewed)
                    <p class="break-all">Diverifikasi oleh: <span class="font-semibold">{{ $vacancy->reviewAdmin?->email ?? 'Email admin tidak tercatat' }}</span></p>
                @endif
            </div>
        @endif
    </div>
    <div class="flex shrink-0 flex-wrap items-center gap-2.5">
        <a href="{{ $detailUrl }}" aria-label="Lihat detail {{ $position }}"
           class="inline-flex min-h-10 items-center gap-2 rounded-lg border border-blue-100 bg-blue-50 px-3.5 py-2 text-sm font-semibold text-[#0055DF] hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2">
            Lihat detail @include('partials.chevron-right')
        </a>
        @if ($allowApproval ?? false)
            @include('admin.vacancies.publish-button')
        @endif
    </div>
</article>
