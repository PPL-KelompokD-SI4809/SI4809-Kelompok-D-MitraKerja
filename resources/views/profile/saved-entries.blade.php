@if ($key === 'skills')
    <ul class="flex flex-wrap gap-2" aria-label="Daftar keterampilan">
        @foreach ($savedItems as $entry)
            <li class="flex max-w-full flex-wrap items-center gap-x-2 gap-y-1 rounded-xl bg-[#EAF3FF] px-3.5 py-1.5 text-sm font-semibold text-[#164B91] [overflow-wrap:anywhere]">
                {{ $entry['name'] }}
                @if (filled($entry['level'] ?? null))
                    <span class="rounded-full bg-white px-2 py-0.5 text-xs font-medium text-[#315987]">{{ $entry['level'] }}</span>
                @endif
            </li>
        @endforeach
    </ul>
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
                <div class="flex flex-wrap items-start justify-between gap-x-4 gap-y-2">
                    <div class="min-w-0">
                        <p class="text-sm font-bold text-[#0B1A30]">{{ $entryTitle }}</p>
                        @if (filled($subtitle))
                            <p class="mt-0.5 text-sm text-slate-600">{{ $subtitle }}</p>
                        @endif
                    </div>
                    @if (filled($badge))
                        <span class="max-w-full rounded-full bg-[#EAF3FF] px-2.5 py-1 text-xs font-semibold text-[#164B91]">{{ $badge }}</span>
                    @endif
                </div>
                @if (filled($dateValue))
                    <p class="mt-2 text-xs text-slate-600"><span class="font-semibold">{{ $dateLabel }}</span> <span class="ml-1">{{ $dateValue }}</span></p>
                @endif
                @if (filled($entry['description'] ?? null))
                    <p class="mt-2 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $entry['description'] }}</p>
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
                    <a href="{{ $entry['url'] }}" target="_blank" rel="noopener noreferrer" class="mt-3 inline-flex min-h-9 items-center rounded-lg border border-blue-100 px-3 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">
                        {{ $key === 'projects' ? 'Buka portofolio' : 'Buka bukti' }} <span class="sr-only"> (buka di tab baru)</span>
                    </a>
                @endif
            </li>
        @endforeach
    </ul>
@endif
