@php
    $candidate = $application->jobSeeker;
    $candidateName = $candidate?->name ?: 'Kandidat tidak tersedia';
    $initials = collect(preg_split('/\s+/u', trim($candidateName)) ?: [])->take(2)
        ->map(fn ($word) => \Illuminate\Support\Str::upper(\Illuminate\Support\Str::substr($word, 0, 1)))->implode('');
    $profile = $candidate?->jobSeekerProfileDetail;
    $statusMeta = $application->statusMeta();
    $submittedAt = $application->submitted_at;
    $updatedAt = $application->status_updated_at;
    $stageDialog = 'candidate-stage-'.$application->id;
@endphp

<article id="candidate-{{ $application->id }}" class="overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white">
    <header class="flex flex-wrap items-center justify-between gap-x-5 gap-y-4 px-5 py-4 sm:px-6 sm:py-5">
        <div class="flex min-w-0 items-start gap-3">
            <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-sm font-bold text-[#0059D4]" aria-hidden="true">{{ $initials }}</span>
            <div class="min-w-0">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                    <h2 class="text-lg font-bold leading-snug [overflow-wrap:anywhere]">{{ $candidateName }}</h2>
                    <span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $statusMeta['badge_class'] }}">{{ $statusMeta['label'] }}</span>
                </div>
                <p class="mt-1.5 flex flex-wrap gap-x-3 gap-y-1 text-xs text-slate-600">
                    @if ($submittedAt)
                        <span>Diajukan @include('jobseeker.applications.time', ['timestamp' => $submittedAt])</span>
                    @endif
                    @if ($updatedAt)
                        <span>Tahap diperbarui @include('jobseeker.applications.time', ['timestamp' => $updatedAt])</span>
                    @endif
                </p>
            </div>
        </div>

        @if ($vacancy)
            <button type="button" data-employer-dialog-target="{{ $stageDialog }}" aria-haspopup="dialog" aria-controls="{{ $stageDialog }}"
                    aria-label="Ubah tahap seleksi {{ $candidateName }}"
                    class="inline-flex min-h-10 shrink-0 cursor-pointer items-center gap-2 rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-[#0059D4] transition-colors hover:border-blue-300 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">
                @include('dashboard.profile-icon', ['icon' => 'edit']) Ubah tahap
            </button>
        @endif
    </header>

    <details class="group/profile border-t border-[#E4ECF8]">
        <summary aria-label="Profil dan CV {{ $candidateName }}"
                 class="flex min-h-12 cursor-pointer list-none items-center justify-between gap-3 px-5 py-3 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-[#F7FAFF] hover:text-[#00449F] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0059D4] sm:px-6 [&::-webkit-details-marker]:hidden">
            <span class="inline-flex items-center gap-2">@include('dashboard.profile-icon', ['icon' => 'person']) Profil dan CV</span>
            @include('partials.chevron-right', ['iconClass' => 'rotate-90 transition-transform group-open/profile:-rotate-90 motion-reduce:transition-none'])
        </summary>
        @include('employer.vacancies.candidate-profile')
    </details>
</article>

@if ($vacancy)
    @include('employer.vacancies.candidate-stage-dialog')
@endif
