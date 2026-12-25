<section class="{{ $panel }} p-5 sm:p-6" aria-labelledby="application-status-heading">
    <h2 id="application-status-heading" class="text-lg font-bold tracking-tight">Status Lamaran Saya</h2>

    @if ($applications->isEmpty())
        <p class="mt-2 text-sm leading-relaxed text-slate-600">Belum ada lamaran yang dikirim.</p>
    @else
        <ul class="mt-2 divide-y divide-[#E4EDF9]">
            @foreach ($applications as $application)
                @php
                    $meta = $application->statusMeta();
                    $vacancy = $application->jobVacancy;
                    $companyName = $vacancy?->employer?->companyProfile?->company_name
                        ?? $vacancy?->employer?->name
                        ?? 'Perusahaan';
                @endphp
                <li class="space-y-1.5 py-3">
                    <div class="min-w-0 [overflow-wrap:anywhere]">
                        <a href="{{ route('jobseeker.applications.status.show', $application->id) }}" class="text-sm font-bold text-[#0B1A30] hover:text-[#0055C8] hover:underline">
                            {{ $vacancy?->position ?? 'Lowongan' }}
                        </a>
                        <p class="text-sm text-slate-600">{{ $companyName }}</p>
                        <p class="mt-1 text-xs text-slate-600">
                            @if ($application->hasStatusUpdate())
                                Diperbarui {{ $application->status_updated_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                            @else
                                Lamaran terkirim, belum ada pembaruan dari perusahaan.
                            @endif
                        </p>
                    </div>
                    <span class="inline-flex w-fit rounded-full px-3 py-1 text-xs font-semibold {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                </li>
            @endforeach
        </ul>
    @endif

    <a href="{{ route('jobseeker.applications.status.index') }}" class="mt-3 inline-flex min-h-10 items-center gap-2 rounded-lg text-sm font-semibold text-[#0055C8] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4">
        Lihat semua lamaran <span aria-hidden="true">→</span>
    </a>
</section>
