@extends('layouts.app')

@section('title', 'Ringkasan Lamaran Saya - MitraKerja')

@section('content')
@php
    $statuses = \App\Enums\ApplicationStatus::cases();
@endphp

<div class="h-full bg-[#E8F0FC] py-8 text-[#0B1A30] sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <header class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <p class="text-xs font-semibold tracking-wider text-[#0055DF] uppercase">Pencari Kerja</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight sm:text-3xl">Ringkasan Lamaran Saya</h1>
                <p class="mt-1.5 text-sm text-[#40547A]">
                    Pantau seluruh lamaran yang telah Anda kirim beserta pembaruan status terbarunya.
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5">
                <a href="{{ route('dashboard.job_seeker') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-xl border border-[#C9D9F1] bg-white px-4 py-2 text-sm font-semibold text-[#0B1A30] transition hover:bg-slate-50">
                    Profil Saya
                </a>
                <a href="{{ route('vacancies.search') }}"
                   class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0055DF] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0046B7]">
                    Cari Lowongan
                </a>
            </div>
        </header>

        @if ($loadError)
            <section role="alert" aria-live="polite" class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 text-red-900">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold">Gagal Memuat Daftar Lamaran</h2>
                        <p class="mt-1 text-sm text-red-800">{{ $loadError }}</p>
                    </div>
                    <a href="{{ route('jobseeker.applications.index') }}"
                       class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-800 transition hover:bg-red-100">
                        Muat Ulang
                    </a>
                </div>
            </section>
        @else
            <section class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" aria-label="Ringkasan status lamaran">
                <div class="rounded-2xl border border-[#D9E5F7] bg-white p-4">
                    <p class="text-xs font-medium text-[#40547A]">Total Lamaran</p>
                    <p class="mt-1 text-2xl font-bold text-[#0B1A30]">{{ $statusCounts['total'] ?? 0 }}</p>
                </div>
                @foreach ($statuses as $status)
                    <div class="rounded-2xl border border-[#D9E5F7] bg-white p-4">
                        <p class="text-xs font-medium text-[#40547A]">{{ $status->label() }}</p>
                        <p class="mt-1 text-2xl font-bold text-[#0B1A30]">{{ $statusCounts[$status->value] ?? 0 }}</p>
                    </div>
                @endforeach
            </section>

            @if ($applications->isEmpty())
                <section class="mt-6 rounded-2xl border border-[#D9E5F7] bg-white p-8 text-center sm:p-10" aria-labelledby="empty-applications-heading">
                    <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#E5EFFF] text-[#0055DF]" aria-hidden="true">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2" />
                            <rect x="9" y="3" width="6" height="4" rx="1" />
                            <path d="M9 12h6M9 16h4" />
                        </svg>
                    </div>
                    <h2 id="empty-applications-heading" class="mt-4 text-lg font-bold text-[#0B1A30]">
                        Belum ada lamaran yang dikirim
                    </h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-[#40547A]">
                        Anda belum memiliki riwayat lamaran pekerjaan. Jelajahi lowongan aktif yang tersedia dan kirim lamaran pertama Anda.
                    </p>
                    <a href="{{ route('vacancies.search') }}"
                       class="mt-5 inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0055DF] px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-[#0046B7]">
                        Jelajahi Lowongan
                    </a>
                </section>
            @else
                <section class="mt-6 space-y-4" aria-label="Daftar lamaran saya">
                    @foreach ($applications as $application)
                        @php
                            $vacancy = $application->jobVacancy;
                            $companyName = $vacancy?->employer?->companyProfile?->company_name
                                ?? $vacancy?->employer?->name
                                ?? 'Perusahaan tidak tersedia';
                            $statusMeta = $application->statusMeta();
                            $submittedAt = $application->submitted_at
                                ? $application->submitted_at->timezone(config('app.timezone'))->format('d M Y, H:i')
                                : '-';
                            $updatedAt = $application->updated_at
                                ? $application->updated_at->timezone(config('app.timezone'))->format('d M Y, H:i')
                                : null;
                        @endphp

                        <article class="rounded-2xl border border-[#D9E5F7] bg-white p-5 transition hover:border-[#B6CCF0] sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <p class="text-sm font-semibold text-[#0055DF]">{{ $companyName }}</p>
                                    <h2 class="mt-1 text-lg font-bold text-[#0B1A30] [overflow-wrap:anywhere]">
                                        {{ $vacancy?->position ?? 'Lowongan tidak lagi tersedia' }}
                                    </h2>

                                    @if ($vacancy)
                                        <p class="mt-1.5 text-sm text-[#40547A]">
                                            {{ $vacancy->location ?: 'Lokasi tidak dicantumkan' }}
                                            @if ($vacancy->employment_type) &middot; {{ $vacancy->employment_type }}@endif
                                            @if ($vacancy->work_arrangement) &middot; {{ $vacancy->work_arrangement }}@endif
                                        </p>
                                    @endif

                                    <div class="mt-3 flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-[#40547A]">
                                        <span>Diajukan pada: <strong class="font-semibold text-[#0B1A30]">{{ $submittedAt }}</strong></span>
                                        @if ($updatedAt)
                                            <span>Diperbarui: {{ $updatedAt }}</span>
                                        @endif
                                    </div>
                                </div>

                                <div class="flex shrink-0 flex-col items-start gap-2 sm:items-end">
                                    <span class="inline-flex items-center rounded-full px-3.5 py-1 text-xs font-semibold {{ $statusMeta['badge_class'] }}">
                                        {{ $statusMeta['label'] }}
                                    </span>
                                    @if ($vacancy?->isActive())
                                        <a href="{{ route('vacancies.show', $vacancy->id) }}"
                                           class="inline-flex items-center gap-1 text-xs font-semibold text-[#0055DF] link-hover">
                                            Lihat Detail Lowongan @include('partials.chevron-right')
                                        </a>
                                    @endif
                                </div>
                            </div>

                            @if ($application->cover_letter)
                                <div class="mt-4 rounded-xl border border-[#E6EEF9] bg-[#FAFCFF] px-4 py-3 text-xs leading-relaxed text-[#253654]">
                                    <span class="font-semibold text-[#0B1A30]">Catatan Lamaran Anda:</span>
                                    <span class="[overflow-wrap:anywhere]">{{ \Illuminate\Support\Str::limit($application->cover_letter, 240) }}</span>
                                </div>
                            @endif
                        </article>
                    @endforeach
                </section>
            @endif
        @endif
    </div>
</div>
@endsection
