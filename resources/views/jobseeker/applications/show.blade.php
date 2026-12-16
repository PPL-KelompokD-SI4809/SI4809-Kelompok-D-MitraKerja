@extends('layouts.app')

@section('title', 'Detail Status Lamaran - MitraKerja')

@section('content')
@php
    $meta = $application->statusMeta();
    $vacancy = $application->jobVacancy;
    $companyName = $vacancy?->employer?->companyProfile?->company_name
        ?? $vacancy?->employer?->name
        ?? 'Perusahaan';
@endphp
<div class="min-h-full bg-[#F3F6FB] text-[#0B1A30]">
    <div class="mx-auto max-w-4xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mb-5">
            <a href="{{ route('jobseeker.applications.status.index') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#0B5FD8] hover:underline">
                <span aria-hidden="true">&larr;</span>
                Kembali ke daftar lamaran
            </a>
            <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Detail Status Lamaran</h1>
        </div>

        <section class="rounded-2xl border border-[#D9E5F7] bg-white p-5 shadow-xs sm:p-7" aria-labelledby="application-position">
            <div class="flex flex-wrap items-start justify-between gap-3 border-b border-[#E4EDF9] pb-5">
                <div class="min-w-0">
                    <h2 id="application-position" class="text-xl font-bold text-[#0B1A30] sm:text-2xl">{{ $vacancy?->position ?? 'Lowongan' }}</h2>
                    <p class="mt-1 text-base font-medium text-slate-700">{{ $companyName }}</p>
                    @if ($vacancy?->location)
                        <p class="mt-0.5 text-sm text-slate-500">{{ $vacancy->location }}</p>
                    @endif
                </div>
                <span class="inline-flex items-center rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $meta['badge_class'] }}">
                    {{ $meta['label'] }}
                </span>
            </div>

            <dl class="mt-5 grid gap-4 sm:grid-cols-2">
                <div class="rounded-xl border border-[#E4EDF9] bg-[#FAFCFF] p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status Seleksi Terbaru</dt>
                    <dd class="mt-1.5 text-base font-bold text-[#0B1A30]">{{ $meta['label'] }}</dd>
                </div>

                <div class="rounded-xl border border-[#E4EDF9] bg-[#FAFCFF] p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Waktu Pembaruan</dt>
                    <dd class="mt-1.5 text-sm font-medium text-[#0B1A30]">
                        @if ($application->hasStatusUpdate())
                            {{ $application->status_updated_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                        @else
                            Lamaran terkirim, belum ada pembaruan dari perusahaan.
                        @endif
                    </dd>
                </div>

                <div class="rounded-xl border border-[#E4EDF9] bg-[#FAFCFF] p-4">
                    <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tanggal Lamaran Dikirim</dt>
                    <dd class="mt-1.5 text-sm font-medium text-[#0B1A30]">
                        {{ ($application->submitted_at ?? $application->created_at)?->timezone(config('app.timezone'))->format('d M Y, H:i') ?? '-' }}
                    </dd>
                </div>

                @if ($vacancy?->employment_type || $vacancy?->work_arrangement)
                    <div class="rounded-xl border border-[#E4EDF9] bg-[#FAFCFF] p-4">
                        <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Tipe &amp; Sistem Kerja</dt>
                        <dd class="mt-1.5 text-sm font-medium text-[#0B1A30]">
                            {{ collect([$vacancy?->employment_type, $vacancy?->work_arrangement])->filter()->implode(' • ') }}
                        </dd>
                    </div>
                @endif
            </dl>

            @if ($application->candidate_note)
                <div class="mt-5 rounded-xl border border-[#D9E5F7] bg-[#F5F9FF] p-4">
                    <h3 class="text-sm font-bold text-[#0B1A30]">Informasi untuk Kandidat</h3>
                    <p class="mt-1.5 text-sm leading-relaxed text-slate-700">{{ $application->candidate_note }}</p>
                </div>
            @endif
        </section>
    </div>
</div>
@endsection
