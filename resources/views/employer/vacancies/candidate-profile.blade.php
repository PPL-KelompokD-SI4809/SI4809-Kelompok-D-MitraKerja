@php
    $hasCv = \App\Support\JobSeekerCv::exists($profile?->cv_path);
    $preferences = $profile?->job_preferences ?? [];
    $sections = \App\Support\JobSeekerSections::SECTIONS;
    $filledSections = [];
    foreach (['skills', 'experience', 'education', 'certifications', 'projects', 'languages', 'activities'] as $section) {
        $entries = collect($profile?->{$section})->filter(fn ($entry) => is_array($entry)
            && collect(array_intersect_key($entry, $sections[$section][1]))->contains(fn ($value) => filled($value)));
        if ($entries->isNotEmpty()) {
            $filledSections[$section] = $entries;
        }
    }
    $identity = [
        'Judul profesional' => $profile?->headline,
        'Kata ganti personal' => $profile?->pronouns,
        'Domisili' => $profile?->residenceLabel(),
        'Kode pos' => $profile?->residence_details['postal_code'] ?? null,
        'Email' => $candidate?->email,
    ];
    $preferenceFields = array_filter([
        'Posisi yang diminati' => $preferences['position'] ?? null,
        'Kota tujuan' => $preferences['location'] ?? null,
        'Tipe pekerjaan' => implode(', ', (array) ($preferences['employment_types'] ?? [])),
        'Sistem kerja' => implode(', ', (array) ($preferences['work_arrangements'] ?? [])),
    ], fn ($value) => filled($value));
    $applicationNotes = array_filter([
        'Ringkasan lamaran' => $application->cover_letter,
        'Catatan untuk kandidat' => $application->candidate_note,
    ], fn ($value) => filled($value));
@endphp

<div class="space-y-4 border-t border-[#E4ECF8] bg-[#F8FBFF] px-5 py-4 text-sm sm:px-6 sm:py-5">
    <section class="rounded-xl border border-[#E4ECF8] bg-white p-4">
        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2">
            <h3 class="text-base font-bold">Data diri</h3>
            @if ($hasCv)
                <a href="{{ route('employer.vacancies.applications.cv', ['vacancy' => $vacancy->id, 'application' => $application->id]) }}"
                   target="_blank" rel="noopener" aria-label="Lihat CV {{ $candidateName }} (tab baru)"
                   class="inline-flex min-h-9 items-center gap-2 rounded-lg border border-blue-200 px-3 py-1.5 font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">
                    @include('dashboard.profile-icon', ['icon' => 'cv']) Lihat CV
                </a>
            @else
                <span class="text-xs text-slate-600">CV belum tersedia</span>
            @endif
        </div>

        @if ($candidate)
            <dl class="mt-3 grid gap-x-5 gap-y-3 sm:grid-cols-2">
                @foreach ($identity as $label => $value)
                    @if (filled($value))
                        <div class="min-w-0">
                            <dt class="text-xs font-semibold text-slate-600">{{ $label }}</dt>
                            <dd class="mt-0.5 [overflow-wrap:anywhere]">{{ $value }}</dd>
                        </div>
                    @endif
                @endforeach
                @if (filled($profile?->about))
                    <div class="min-w-0 sm:col-span-full">
                        <dt class="text-xs font-semibold text-slate-600">Tentang saya</dt>
                        <dd class="mt-1 leading-relaxed whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $profile->about }}</dd>
                    </div>
                @endif
            </dl>
            @unless ($profile)
                <p class="mt-3 text-slate-600">Kandidat belum melengkapi profilnya.</p>
            @endunless
        @else
            <p class="mt-3 text-slate-600">Profil kandidat tidak tersedia.</p>
        @endif
    </section>

    @if ($preferenceFields !== [])
        <section class="rounded-xl border border-[#E4ECF8] bg-white p-4">
            <h3 class="text-base font-bold">Preferensi Kerja</h3>
            <dl class="mt-3 grid gap-x-5 gap-y-3 sm:grid-cols-2">
                @foreach ($preferenceFields as $label => $value)
                    <div class="min-w-0">
                        <dt class="text-xs font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="mt-0.5 [overflow-wrap:anywhere]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif

    @if ($filledSections !== [])
        <div data-candidate-profile-sections @class(['grid items-start gap-4', 'sm:grid-cols-2' => count($filledSections) > 1])>
            @foreach ($filledSections as $section => $entries)
                @include('employer.vacancies.candidate-profile-section', [
                    'title' => $sections[$section][0],
                    'sectionKey' => $section,
                    'fields' => $sections[$section][1],
                    'entries' => $entries,
                ])
            @endforeach
        </div>
    @endif

    @if ($applicationNotes !== [])
        <section class="rounded-xl border border-[#E4ECF8] bg-white p-4">
            <h3 class="text-base font-bold">Informasi lamaran</h3>
            <dl class="mt-3 space-y-3">
                @foreach ($applicationNotes as $label => $value)
                    <div>
                        <dt class="text-xs font-semibold text-slate-600">{{ $label }}</dt>
                        <dd class="mt-1 leading-relaxed whitespace-pre-wrap [overflow-wrap:anywhere]">{{ $value }}</dd>
                    </div>
                @endforeach
            </dl>
        </section>
    @endif
</div>
