@extends('layouts.app')

@section('title', 'Status Lamaran Saya - MitraKerja')

@section('content')
<div class="min-h-full bg-[#F3F6FB] text-[#0B1A30]">
    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8">
        <div class="mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <a href="{{ route('dashboard.job_seeker') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-[#0B5FD8] hover:underline">
                    <span aria-hidden="true">&larr;</span>
                    Kembali ke dashboard
                </a>
                <h1 class="mt-2 text-2xl font-bold tracking-tight sm:text-3xl">Status Lamaran Saya</h1>
                <p class="mt-1 text-sm text-slate-600">Pantau tahap seleksi terbaru dari setiap lamaran yang telah Anda kirim.</p>
            </div>
            <a href="{{ route('home') }}#lowongan-terbaru" class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0B5FD8] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5]">
                Cari Lowongan
            </a>
        </div>

        <section class="rounded-2xl border border-[#D9E5F7] bg-white p-5 shadow-xs sm:p-7" aria-labelledby="applications-list-heading">
            <h2 id="applications-list-heading" class="sr-only">Daftar Lamaran</h2>

            @if ($applications->isEmpty())
                <div class="rounded-xl border border-[#D9E5F7] bg-[#FAFCFF] p-6 text-center">
                    <p class="text-base font-bold text-[#0B1A30]">Belum ada lamaran yang dikirim.</p>
                    <p class="mt-1 text-sm text-slate-600">Jelajahi lowongan yang tersedia dan kirim lamaran Anda untuk memantau status seleksinya di sini.</p>
                    <a href="{{ route('home') }}#lowongan-terbaru" class="mt-4 inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0B5FD8] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5]">
                        Lihat Lowongan
                    </a>
                </div>
            @else
                <ul class="divide-y divide-[#E4EDF9]">
                    @foreach ($applications as $application)
                        @php
                            $meta = $application->statusMeta();
                            $vacancy = $application->jobVacancy;
                            $companyName = $vacancy?->employer?->companyProfile?->company_name
                                ?? $vacancy?->employer?->name
                                ?? 'Perusahaan';
                        @endphp
                        <li class="py-5 first:pt-0 last:pb-0">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2.5">
                                        <h3 class="text-lg font-bold text-[#0B1A30]">
                                            <a href="{{ route('jobseeker.applications.status.show', $application->id) }}" class="hover:text-[#0B5FD8] hover:underline">
                                                {{ $vacancy?->position ?? 'Lowongan' }}
                                            </a>
                                        </h3>
                                        <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $meta['badge_class'] }}">
                                            {{ $meta['label'] }}
                                        </span>
                                    </div>
                                    <p class="mt-1 text-sm font-medium text-slate-700">{{ $companyName }}</p>
                                    @if ($vacancy?->location)
                                        <p class="mt-0.5 text-sm text-slate-500">{{ $vacancy->location }}</p>
                                    @endif

                                    <div class="mt-3 text-sm text-slate-600">
                                        @if ($application->hasStatusUpdate())
                                            <p>
                                                Diperbarui pada
                                                <span class="font-semibold text-[#0B1A30]">
                                                    {{ $application->status_updated_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                                                </span>
                                            </p>
                                        @else
                                            <p class="font-medium text-slate-600">Lamaran terkirim, belum ada pembaruan dari perusahaan.</p>
                                        @endif
                                    </div>
                                </div>

                                <div class="shrink-0">
                                    <a href="{{ route('jobseeker.applications.status.show', $application->id) }}" class="inline-flex min-h-10 items-center justify-center rounded-xl border border-[#D9E5F7] bg-[#F8FBFF] px-4 py-2 text-sm font-semibold text-[#0B5FD8] transition-colors hover:bg-blue-50">
                                        Lihat Detail
                                    </a>
                                </div>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
