@extends('layouts.app')

@section('title', 'Detail Status Lamaran - MitraKerja')

@section('content')
@php
    use App\Enums\ApplicationStatus;

    $meta = $application->statusMeta();
    $vacancy = $application->jobVacancy;
    $companyName = $vacancy?->employer?->companyProfile?->company_name ?: ($vacancy?->employer?->name ?: 'Perusahaan');
    $workType = $vacancy?->workTypeSummary();
    $submittedAt = $application->submitted_at ?? $application->created_at;
    $updatedAt = $application->status_updated_at;
    $statusMessage = match ($application->statusEnum()) {
        ApplicationStatus::SUBMITTED => $updatedAt
            ? 'Lamaran Anda sudah dikirim ke perusahaan.'
            : 'Lamaran terkirim, belum ada pembaruan dari perusahaan.',
        ApplicationStatus::PROCESSED => 'Perusahaan sedang meninjau lamaran Anda.',
        ApplicationStatus::INTERVIEW => 'Perusahaan melanjutkan lamaran Anda ke tahap wawancara.',
        ApplicationStatus::ACCEPTED => 'Perusahaan telah menerima lamaran Anda.',
        ApplicationStatus::REJECTED => 'Perusahaan tidak melanjutkan lamaran Anda.',
        default => 'Informasi tahap seleksi belum tersedia.',
    };
@endphp

<div data-jobseeker-applications class="bg-[#E8F0FC] text-[#0B1A30]">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:pb-12">
        <a href="{{ route('jobseeker.applications.status.index', $listContext) }}" class="mb-4 inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">
            @include('partials.chevron-left') Kembali ke daftar lamaran
        </a>

        <header class="mb-5 flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:px-7 sm:py-6">
            <div class="flex min-w-0 items-start gap-4">
                <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]" aria-hidden="true">@include('dashboard.profile-icon', ['icon' => 'experience'])</span>
                <div class="min-w-0 [overflow-wrap:anywhere]">
                    <p class="mb-1 text-sm font-semibold text-[#0059D4]">Detail Status Lamaran</p>
                    <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">{{ $vacancy?->position ?: 'Lowongan' }}</h1>
                    <p class="mt-2 flex flex-wrap gap-x-3 gap-y-1 text-sm text-slate-600">
                        <span class="font-semibold text-slate-700">{{ $companyName }}</span>
                        @if ($vacancy?->location)
                            <span>{{ $vacancy->location }}</span>
                        @endif
                    </p>
                </div>
            </div>
            @if ($vacancy?->isPublished())
                <a href="{{ route('vacancies.show', $vacancy) }}" class="inline-flex min-h-10 shrink-0 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">
                    Lihat lowongan @include('partials.chevron-right')
                </a>
            @endif
        </header>

        <div class="grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(17rem,22rem)]">
            <div class="grid gap-5">
                <section class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-7" aria-labelledby="selection-heading">
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h2 id="selection-heading" class="text-lg font-bold">Tahap seleksi saat ini</h2>
                        <span class="inline-flex rounded-full px-3 py-1 text-sm font-semibold {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                    </div>
                    <p class="mt-3 text-sm leading-relaxed text-slate-700">{{ $statusMessage }}</p>
                </section>

                <section class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-7" aria-labelledby="company-message-heading">
                    <h2 id="company-message-heading" class="text-lg font-bold">Pesan perusahaan</h2>
                    @if (filled($application->candidate_note))
                        <p class="mt-3 whitespace-pre-wrap rounded-xl bg-[#F1F6FE] p-4 text-sm leading-relaxed text-slate-800 [overflow-wrap:anywhere]">{{ $application->candidate_note }}</p>
                    @else
                        <p class="mt-2 text-sm leading-relaxed text-slate-600">Belum ada pesan dari perusahaan.</p>
                    @endif
                </section>
            </div>

            <section class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6" aria-labelledby="application-info-heading">
                <h2 id="application-info-heading" class="text-lg font-bold">Informasi lamaran</h2>
                <dl class="mt-2 divide-y divide-[#E4EDF9] text-sm">
                    <div class="py-3">
                        <dt class="text-slate-600">Lamaran dikirim</dt>
                        <dd class="mt-1 font-semibold">
                            @if ($submittedAt)
                                @include('jobseeker.applications.time', ['timestamp' => $submittedAt])
                            @else
                                Belum tersedia
                            @endif
                        </dd>
                    </div>
                    <div class="py-3">
                        <dt class="text-slate-600">Terakhir diperbarui</dt>
                        <dd class="mt-1 font-semibold">
                            @if ($updatedAt)
                                @include('jobseeker.applications.time', ['timestamp' => $updatedAt])
                            @else
                                Belum ada pembaruan
                            @endif
                        </dd>
                    </div>
                    @if ($workType)
                        <div class="pt-3">
                            <dt class="text-slate-600">Tipe &amp; sistem kerja</dt>
                            <dd class="mt-1 font-semibold [overflow-wrap:anywhere]">{{ $workType }}</dd>
                        </div>
                    @endif
                </dl>
            </section>
        </div>
    </div>
</div>
@endsection
