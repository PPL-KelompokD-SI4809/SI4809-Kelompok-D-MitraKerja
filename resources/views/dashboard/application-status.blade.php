<section class="{{ $panel }} flex min-h-0 flex-col p-5 sm:p-6" aria-labelledby="application-status-heading">
    <h2 id="application-status-heading" class="shrink-0 text-lg font-bold tracking-tight">Status Lamaran Saya</h2>

    @if ($applications->isEmpty())
        <p class="mt-2 text-sm leading-relaxed text-slate-600">Belum ada lamaran yang dikirim.</p>
    @else
        <ul class="mt-2 divide-y divide-[#E4EDF9] lg:min-h-0 lg:overflow-y-auto">
            @foreach ($applications as $application)
                @php
                    $meta = $application->statusMeta();
                    $vacancy = $application->jobVacancy;
                    $companyName = $vacancy?->employer?->companyProfile?->company_name
                        ?? $vacancy?->employer?->name
                        ?? 'Perusahaan';
                @endphp
                <li class="space-y-2 py-3">
                    <div class="min-w-0 [overflow-wrap:anywhere]">
                        <a href="{{ route('jobseeker.applications.status.show', $application->id) }}" class="block rounded-sm text-sm font-bold leading-snug text-[#0B1A30] transition-colors hover:text-[#0055C8] focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                            {{ $vacancy?->position ?? 'Lowongan' }}
                        </a>
                        <p class="mt-1 text-sm text-slate-600">{{ $companyName }}</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1.5">
                        <span class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                        @if ($timestamp = $application->status_updated_at ?? $application->submitted_at ?? $application->created_at)
                            <p class="text-xs text-slate-600">
                                {{ $application->hasStatusUpdate() ? 'Diperbarui' : 'Dikirim' }}
                                @include('jobseeker.applications.time', ['timestamp' => $timestamp])
                            </p>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    <a href="{{ route('jobseeker.applications.status.index') }}" class="mt-2 inline-flex min-h-10 shrink-0 items-center gap-2 self-start rounded-lg text-sm font-semibold text-[#0055C8] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">
        Lihat semua lamaran @include('partials.chevron-right')
    </a>
</section>
