@extends('layouts.app')

@section('title', $vacancy->position.' - MitraKerja')

@section('content')
@php
    $companyName = $vacancy->employer?->companyProfile?->company_name ?? $vacancy->employer?->name ?? 'Perusahaan';
    $industry = $vacancy->employer?->companyProfile?->industry;
    $statusMeta = $existingApplication?->statusMeta();
    $languagesList = collect($vacancy->languages ?? [])->map(function ($lang, $idx) use ($vacancy) {
        $level = $vacancy->language_levels[$idx] ?? null;

        return $level ? $lang.' ('.$level.')' : $lang;
    })->filter()->values()->all();
    $experienceList = collect($vacancy->experience_requirements ?? [])->map(function ($item) {
        if (! is_array($item)) {
            return null;
        }
        $field = $item['field'] ?? null;
        $months = $item['months'] ?? null;
        if ($field && $months !== null && $months !== '') {
            return $field.' ('.$months.' bulan)';
        }

        return $field ?: ($months !== null && $months !== '' ? $months.' bulan' : null);
    })->filter()->values()->all();
    if ($experienceList === [] && ($vacancy->experience_field || $vacancy->experience_months !== null)) {
        $experienceList = [trim(($vacancy->experience_field ?? '').($vacancy->experience_months !== null ? ' ('.$vacancy->experience_months.' bulan)' : ''))];
    }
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
                    {{ $companyName }} &middot; {{ $industry ?: 'Bidang usaha belum tersedia' }}
                </p>
                <h1 class="mt-2 text-2xl font-bold tracking-tight text-[#0B1A30] sm:text-3xl">{{ $vacancy->position ?: 'Belum tersedia' }}</h1>
                <p class="mt-2 text-sm text-[#40547A]">
                    {{ $vacancy->location ?: 'Belum tersedia' }}
                    &middot; {{ $vacancy->employment_type ?: 'Belum tersedia' }}
                    &middot; {{ $vacancy->work_arrangement ?: 'Belum tersedia' }}
                    @if ($vacancy->published_at)
                        &middot; Ditayangkan {{ $vacancy->published_at->translatedFormat('d M Y') }}
                    @endif
                </p>
            </header>

            <div class="mt-6 space-y-6 text-sm leading-relaxed text-[#253654]">
                <section aria-labelledby="vacancy-description-heading">
                    <h2 id="vacancy-description-heading" class="text-base font-bold text-[#0B1A30]">Deskripsi Pekerjaan</h2>
                    <p class="mt-2 whitespace-pre-wrap">{{ is_string($vacancy->description) && trim($vacancy->description) !== '' ? $vacancy->description : 'Belum tersedia' }}</p>
                </section>

                <section aria-labelledby="vacancy-requirements-heading">
                    <h2 id="vacancy-requirements-heading" class="text-base font-bold text-[#0B1A30]">Persyaratan</h2>
                    <p class="mt-2 whitespace-pre-wrap">{{ is_string($vacancy->requirements) && trim($vacancy->requirements) !== '' ? $vacancy->requirements : 'Belum tersedia' }}</p>
                </section>

                <section aria-labelledby="vacancy-qualifications-heading">
                    <h2 id="vacancy-qualifications-heading" class="text-base font-bold text-[#0B1A30]">Kualifikasi</h2>
                    <p class="mt-2 whitespace-pre-wrap">{{ is_string($vacancy->qualifications) && trim($vacancy->qualifications) !== '' ? $vacancy->qualifications : 'Belum tersedia' }}</p>
                </section>

                <section aria-labelledby="vacancy-meta-heading">
                    <h2 id="vacancy-meta-heading" class="text-base font-bold text-[#0B1A30]">Informasi Pekerjaan &amp; Kualifikasi Tambahan</h2>
                    <dl class="mt-3 grid gap-4 rounded-xl border border-[#E6EEF9] bg-[#FAFCFF] p-4 sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-[#0B1A30]">Tipe pekerjaan</dt>
                            <dd class="mt-1 text-[#40547A]">{{ $vacancy->employment_type ?: 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-[#0B1A30]">Sistem kerja</dt>
                            <dd class="mt-1 text-[#40547A]">{{ $vacancy->work_arrangement ?: 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-[#0B1A30]">Pendidikan minimal</dt>
                            <dd class="mt-1 text-[#40547A]">
                                @if ($vacancy->education_level)
                                    {{ $vacancy->education_level }}@if ($vacancy->education_field) ({{ $vacancy->education_field }})@endif
                                @else
                                    Belum tersedia
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-[#0B1A30]">Pengalaman kerja</dt>
                            <dd class="mt-1 text-[#40547A]">{{ $experienceList !== [] ? implode(', ', $experienceList) : 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-[#0B1A30]">Kemampuan bahasa</dt>
                            <dd class="mt-1 text-[#40547A]">{{ $languagesList !== [] ? implode(', ', $languagesList) : 'Belum tersedia' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-[#0B1A30]">Keterampilan nilai tambah</dt>
                            <dd class="mt-1 text-[#40547A]">{{ is_array($vacancy->preferred_skills) && count($vacancy->preferred_skills) > 0 ? implode(', ', $vacancy->preferred_skills) : 'Belum tersedia' }}</dd>
                        </div>
                    </dl>
                </section>

                <section aria-labelledby="vacancy-skills-heading">
                    <h2 id="vacancy-skills-heading" class="text-base font-bold text-[#0B1A30]">Keterampilan yang Dibutuhkan</h2>
                    @if (is_array($vacancy->required_skills) && count($vacancy->required_skills) > 0)
                        <ul class="mt-2 flex flex-wrap gap-2">
                            @foreach ($vacancy->required_skills as $skill)
                                <li class="rounded-full border border-[#CFDFF8] bg-[#F5F9FF] px-3 py-1 text-xs font-semibold text-[#164B91]">{{ $skill }}</li>
                            @endforeach
                        </ul>
                    @else
                        <p class="mt-2 text-[#40547A]">Belum tersedia</p>
                    @endif
                </section>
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
