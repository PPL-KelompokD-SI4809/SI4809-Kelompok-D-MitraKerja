@extends('layouts.app')

@section('title', $vacancy->position.' - MitraKerja')

@section('content')
@php
    $companyName = $vacancy->employer?->companyProfile?->company_name ?? $vacancy->employer?->name ?? 'Perusahaan';
    $industry = $vacancy->employer?->companyProfile?->industry;
    $statusMeta = $existingApplication?->statusMeta();
@endphp

<div class="bg-[#E8F0FC] py-10 sm:py-14">
    <div class="mx-auto max-w-4xl px-5 sm:px-8">
        <a href="{{ route('vacancies.search') }}" class="inline-flex items-center gap-2 text-sm font-semibold text-[#0055DF] hover:underline">
            <span aria-hidden="true">&larr;</span> Kembali ke daftar lowongan
        </a>

        @if (session('status'))
            <div role="status" class="mt-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                <p class="font-semibold">{{ session('status') }}</p>
                <p class="mt-1 text-emerald-800">Status awal lamaran: Dikirim. Lamaran Anda telah tercatat di sistem.</p>
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mt-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900">
                <p class="font-semibold">Lamaran tidak dapat dikirim:</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <article class="mt-6 rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8">
            <header class="border-b border-[#E6EEF9] pb-6">
                <p class="text-sm font-medium text-[#40547A]">
                    {{ $companyName }}@if ($industry) &middot; {{ $industry }}@endif
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-[#0B1A30] sm:text-3xl">{{ $vacancy->position }}</h1>
                <p class="mt-2 text-sm text-[#40547A]">
                    {{ $vacancy->location ?: 'Lokasi tidak dicantumkan' }}
                    @if ($vacancy->employment_type) &middot; {{ $vacancy->employment_type }}@endif
                    @if ($vacancy->work_arrangement) &middot; {{ $vacancy->work_arrangement }}@endif
                </p>
            </header>

            <div class="mt-6 space-y-6 text-sm leading-relaxed text-[#253654]">
                @if ($vacancy->description)
                    <section aria-labelledby="vacancy-description-heading">
                        <h2 id="vacancy-description-heading" class="text-base font-bold text-[#0B1A30]">Deskripsi Pekerjaan</h2>
                        <p class="mt-2 whitespace-pre-wrap">{{ $vacancy->description }}</p>
                    </section>
                @endif

                @if ($vacancy->requirements)
                    <section aria-labelledby="vacancy-requirements-heading">
                        <h2 id="vacancy-requirements-heading" class="text-base font-bold text-[#0B1A30]">Persyaratan</h2>
                        <p class="mt-2 whitespace-pre-wrap">{{ $vacancy->requirements }}</p>
                    </section>
                @endif

                @if ($vacancy->qualifications)
                    <section aria-labelledby="vacancy-qualifications-heading">
                        <h2 id="vacancy-qualifications-heading" class="text-base font-bold text-[#0B1A30]">Kualifikasi</h2>
                        <p class="mt-2 whitespace-pre-wrap">{{ $vacancy->qualifications }}</p>
                    </section>
                @endif

                @if (is_array($vacancy->required_skills) && count($vacancy->required_skills) > 0)
                    <section aria-labelledby="vacancy-skills-heading">
                        <h2 id="vacancy-skills-heading" class="text-base font-bold text-[#0B1A30]">Keterampilan yang Dibutuhkan</h2>
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($vacancy->required_skills as $skill)
                                <li class="rounded-full border border-[#CFDFF8] bg-[#F5F9FF] px-3 py-1 text-xs font-semibold text-[#164B91]">{{ $skill }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            @if ($vacancyMatch !== null)
                @include('vacancies.match-details', ['match' => $vacancyMatch])
            @endif

            <section class="mt-8 border-t border-[#E6EEF9] pt-6" aria-labelledby="apply-section-heading">
                <h2 id="apply-section-heading" class="text-lg font-bold text-[#0B1A30]">Pengiriman Lamaran</h2>

                @auth
                    @if (auth()->user()->isJobSeeker())
                        @if ($existingApplication)
                            <div class="mt-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-[#0B1A30]">
                                <div class="flex flex-wrap items-center gap-2">
                                    <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-semibold {{ $statusMeta['badge_class'] }}">
                                        Sudah Dilamar &middot; {{ $statusMeta['label'] }}
                                    </span>
                                    @if ($existingApplication->submitted_at)
                                        <span class="text-xs text-[#40547A]">Dikirim pada {{ $existingApplication->submitted_at->format('d M Y H:i') }}</span>
                                    @endif
                                </div>
                                <p class="mt-2 text-[#253654]">Anda sudah mengirimkan lamaran untuk lowongan ini.</p>
                                <a href="{{ route('jobseeker.applications.index') }}" class="mt-2 inline-block text-xs font-semibold text-[#0055DF] hover:underline">
                                    Lihat Ringkasan Lamaran &rarr;
                                </a>
                            </div>
                        @else
                            <form method="POST" action="{{ route('jobseeker.vacancies.apply', $vacancy->id) }}" class="mt-4 space-y-4">
                                @csrf
                                <div>
                                    <label for="cover_letter" class="block text-sm font-medium text-[#0B1A30]">Catatan / Surat Lamaran Singkat (Opsional)</label>
                                    <textarea id="cover_letter" name="cover_letter" rows="4" maxlength="2000" placeholder="Jelaskan secara singkat pengalaman atau alasan Anda melamar posisi ini..." class="mt-1.5 w-full rounded-xl border border-[#C9D9F1] bg-white px-4 py-3 text-sm text-[#0B1A30] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]">{{ old('cover_letter') }}</textarea>
                                </div>
                                <button type="submit" class="cursor-pointer rounded-xl bg-[#0055DF] px-6 py-3 text-sm font-semibold text-white hover:bg-[#0046B7] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]">
                                    Kirim Lamaran
                                </button>
                            </form>
                        @endif
                    @else
                        <div class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                            Hanya akun pencari kerja yang dapat mengirim lamaran.
                        </div>
                    @endif
                @else
                    <div class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#D9E5F7] bg-[#FAFCFF] p-4">
                        <p class="text-sm text-[#40547A]">Silakan masuk menggunakan akun pencari kerja untuk mengirim lamaran.</p>
                        <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl bg-[#0055DF] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0046B7]">Masuk untuk Melamar</a>
                    </div>
                @endauth
            </section>
        </article>
    </div>
</div>
@endsection
