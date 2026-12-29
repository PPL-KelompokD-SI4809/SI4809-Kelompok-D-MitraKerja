@if ($key === 'skills')
    @php
        $skillsByLevel = collect($savedItems)->groupBy(fn ($entry) => filled($entry['level'] ?? null) ? $entry['level'] : 'Tingkat belum diisi');
    @endphp
    <dl class="divide-y divide-[#E4EDF9]">
        @foreach ($skillsByLevel as $level => $entries)
            <div class="grid gap-x-5 gap-y-2 py-3 first:pt-0 last:pb-0 sm:grid-cols-[minmax(9rem,1fr)_minmax(0,2fr)] sm:items-baseline">
                <dt class="text-sm font-semibold text-slate-700">{{ $level }}</dt>
                <dd class="min-w-0">
                    <ul class="flex flex-wrap gap-2">
                        @foreach ($entries as $entry)
                            <li class="max-w-full rounded-lg bg-[#EAF3FF] px-2.5 py-1 text-sm font-medium text-[#164B91] [overflow-wrap:anywhere]">{{ $entry['name'] }}</li>
                        @endforeach
                    </ul>
                </dd>
            </div>
        @endforeach
    </dl>
@else
    <ul class="divide-y divide-[#E4EDF9]">
        @foreach ($savedItems as $entry)
            @php
                $definitions = $sections[$key][1];
                $entryTitle = match ($key) {
                    'experience' => $entry['position'],
                    'education' => $entry['school'],
                    'languages' => $definitions['language_code']['options'][$entry['language_code']] ?? $entry['language_code'],
                    default => $entry['name'],
                };
                $subtitle = match ($key) {
                    'experience' => $entry['company'],
                    'education' => $entry['program'],
                    'certifications' => $entry['issuer'],
                    'projects' => $entry['role'] ?? null,
                    'activities' => $entry['role'],
                    default => null,
                };
                $badge = match ($key) {
                    'experience' => $definitions['experience_type']['options'][$entry['experience_type'] ?? ''] ?? null,
                    'education' => $entry['education_level'] ?? null,
                    'certifications' => $definitions['credential_type']['options'][$entry['credential_type']] ?? null,
                    'languages' => $entry['level'],
                    'activities' => $definitions['activity_type']['options'][$entry['activity_type']] ?? null,
                    default => null,
                };
                $dateLabel = 'Tahun';
                $dateValue = $entry['year'] ?? null;
                if ($key === 'education') {
                    $dateLabel = 'Tahun lulus';
                    $dateValue = $entry['graduation_year'] ?? null;
                } elseif ($key === 'certifications') {
                    $dateLabel = 'Tahun diperoleh';
                }
                if (isset($entry['started_month'])) {
                    $formatMonth = fn ($month) => \Illuminate\Support\Carbon::createFromFormat('!Y-m', $month)->locale('id')->translatedFormat('M Y');
                    $dateLabel = 'Periode';
                    $dateValue = $formatMonth($entry['started_month']).' – '.(isset($entry['ended_month']) ? $formatMonth($entry['ended_month']) : 'Sekarang');
                }
            @endphp
            <li class="py-4 first:pt-0 last:pb-0 [overflow-wrap:anywhere]">
                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                    <h3 class="min-w-0 text-base font-bold leading-snug text-[#0B1A30]">{{ $entryTitle }}</h3>
                    @if (filled($badge))
                        <span class="max-w-full rounded-full bg-[#EAF3FF] px-2.5 py-1 text-xs font-semibold text-[#164B91]">{{ $badge }}</span>
                    @endif
                </div>
                @if (filled($subtitle))
                    <p class="mt-1 text-sm font-medium text-slate-700">{{ $subtitle }}</p>
                @endif
                @if (filled($dateValue))
                    <dl class="mt-1 flex flex-wrap items-baseline gap-x-2 gap-y-0.5 text-sm text-slate-600">
                        <dt>{{ $dateLabel }}</dt>
                        <dd class="font-medium tabular-nums">{{ $dateValue }}</dd>
                    </dl>
                @endif
                @if (filled($entry['description'] ?? null))
                    <p class="mt-3 max-w-prose text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $entry['description'] }}</p>
                @endif
                @if (! empty($entry['skills']))
                    <p class="mt-3 text-xs font-semibold text-slate-600">Keterampilan yang digunakan</p>
                    <ul class="mt-2 flex flex-wrap gap-1.5" aria-label="Keterampilan yang digunakan">
                        @foreach ($entry['skills'] as $skill)
                            <li class="rounded-full bg-[#EAF3FF] px-2.5 py-1 text-xs font-semibold text-[#164B91]">{{ $skill }}</li>
                        @endforeach
                    </ul>
                @endif
                @if (filled($entry['url'] ?? null))
                    <a href="{{ $entry['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-2 inline-flex min-h-9 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">
                        {{ $key === 'projects' ? 'Buka portofolio' : 'Buka bukti' }} @include('partials.chevron-right')<span class="sr-only"> (buka di tab baru)</span>
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
@endif
