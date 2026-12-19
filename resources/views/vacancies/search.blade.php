@extends('layouts.app')

@section('title', 'Cari Lowongan - MitraKerja')

@section('content')
<div class="bg-[#E8F0FC] py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-5 sm:px-8">
        <h1 class="text-3xl font-bold tracking-tight text-[#0B1A30] sm:text-4xl">Cari lowongan kerja</h1>
        <p class="mt-3 text-[#40547A]">Temukan lowongan berdasarkan posisi, kata kunci, atau nama perusahaan.</p>

        <form action="{{ route('vacancies.search') }}" method="get" role="search" class="mt-6 flex flex-col gap-3 sm:flex-row">
            <label for="vacancy-search" class="sr-only">Cari posisi, kata kunci, atau perusahaan</label>
            <input id="vacancy-search" name="q" type="search" maxlength="100" value="{{ $keyword }}" placeholder="Contoh: administrasi atau nama perusahaan" class="min-w-0 flex-1 rounded-xl border border-[#C9D9F1] bg-white px-4 py-3 text-[#0B1A30] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]">
            <button type="submit" class="rounded-xl bg-[#0055DF] px-7 py-3 font-semibold text-white hover:bg-[#0046B7] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]">Cari</button>
        </form>

        <div class="mt-8" aria-live="polite">
            @if (session('status'))
                <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                    <p class="font-semibold">{{ session('status') }}</p>
                    <p class="mt-1 text-emerald-800">Status awal lamaran: Dikirim. Lamaran Anda telah tercatat di sistem.</p>
                </div>
            @endif

            @if ($errors->any())
                <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900">
                    <p class="font-semibold">Lamaran tidak dapat dikirim:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <h2 class="text-xl font-semibold text-[#0B1A30]">{{ $keyword !== '' ? 'Hasil pencarian' : 'Lowongan tersedia' }}</h2>
            @if ($loadFailed)
                <div class="mt-5 rounded-2xl border border-red-200 bg-white p-6 text-red-800" role="alert">
                    <p>Daftar lowongan gagal dimuat. Coba lagi beberapa saat lagi.</p>
                    <a href="{{ route('vacancies.search', $keyword !== '' ? ['q' => $keyword] : []) }}" class="mt-3 inline-flex font-semibold underline">Muat ulang</a>
                </div>
            @else
                <p class="mt-1 text-sm text-[#40547A]">{{ $vacancies->total() }} lowongan{{ $keyword !== '' ? ' untuk “'.$keyword.'”' : '' }}</p>
                <div class="mt-5 space-y-3">
                    @forelse ($vacancies as $vacancy)
                    @php
                        $existingApplication = isset($appliedApplications) ? $appliedApplications->get($vacancy->id) : null;
                        $statusMeta = $existingApplication?->statusMeta();
                    @endphp
                    <article class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm text-[#40547A]">{{ $vacancy->employer?->companyProfile?->company_name ?? $vacancy->employer?->name ?? 'Perusahaan' }}</p>
                                <h3 class="mt-1 text-lg font-semibold text-[#0B1A30]">
                                    <a href="{{ route('vacancies.show', $vacancy->id) }}" class="hover:text-[#0055DF] hover:underline">{{ $vacancy->position }}</a>
                                </h3>
                                <p class="mt-2 text-sm text-[#40547A]">{{ $vacancy->location ?: 'Lokasi tidak dicantumkan' }}@if ($vacancy->employment_type) · {{ $vacancy->employment_type }}@endif @if ($vacancy->work_arrangement) · {{ $vacancy->work_arrangement }}@endif</p>
                            </div>
                            <div class="flex shrink-0 flex-wrap items-center gap-2">
                                <a href="{{ route('vacancies.show', $vacancy->id) }}" class="inline-flex items-center rounded-xl border border-[#C9D9F1] bg-white px-4 py-2 text-sm font-semibold text-[#0B1A30] hover:bg-[#F5F9FF]">Lihat Detail</a>
                                @auth
                                    @if (auth()->user()->isJobSeeker())
                                        @if ($existingApplication)
                                            <span class="inline-flex items-center rounded-xl px-3.5 py-2 text-xs font-semibold {{ $statusMeta['badge_class'] }}">
                                                Sudah Dilamar · {{ $statusMeta['label'] }}
                                            </span>
                                        @endif
                                    @else
                                        <span class="text-xs font-medium text-[#40547A]">Hanya pencari kerja yang dapat melamar</span>
                                    @endif
                                @else
                                    <a href="{{ route('login') }}" class="inline-flex items-center rounded-xl bg-[#0055DF] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0046B7]">Masuk untuk Melamar</a>
                                @endauth
                            </div>
                        </div>

                        @auth
                            @if (auth()->user()->isJobSeeker() && ! $existingApplication)
                                <details class="mt-4 border-t border-[#E6EEF9] pt-4">
                                    <summary class="inline-flex cursor-pointer list-none items-center rounded-xl bg-[#0055DF] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0046B7] [&::-webkit-details-marker]:hidden">
                                        Lamar Sekarang
                                    </summary>
                                    <form method="POST" action="{{ route('jobseeker.vacancies.apply', $vacancy->id) }}" class="mt-4 space-y-3 rounded-xl border border-[#D9E5F7] bg-[#FAFCFF] p-4">
                                        @csrf
                                        <div>
                                            <label for="cover-letter-{{ $vacancy->id }}" class="block text-sm font-medium text-[#0B1A30]">Catatan / Surat Lamaran Singkat (Opsional)</label>
                                            <textarea id="cover-letter-{{ $vacancy->id }}" name="cover_letter" rows="3" maxlength="2000" placeholder="Ceritakan singkat pengalaman atau kesiapan Anda untuk posisi ini..." class="mt-1.5 w-full rounded-xl border border-[#C9D9F1] bg-white px-3.5 py-2.5 text-sm text-[#0B1A30] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]">{{ old('job_vacancy_id') == $vacancy->id ? old('cover_letter') : '' }}</textarea>
                                        </div>
                                        <div class="flex items-center justify-end">
                                            <button type="submit" class="cursor-pointer rounded-xl bg-[#0055DF] px-5 py-2.5 text-sm font-semibold text-white hover:bg-[#0046B7]">Kirim Lamaran</button>
                                        </div>
                                    </form>
                                </details>
                            @endif
                        @endauth
                    </article>
                @empty
                    <div class="rounded-2xl border border-[#D9E5F7] bg-white p-6 text-[#40547A]">
                        {{ $keyword !== '' ? 'Tidak ada lowongan yang cocok. Coba kata kunci lain.' : 'Belum ada lowongan yang tersedia saat ini.' }}
                    </div>
                @endforelse
            </div>
                <div class="mt-6">{{ $vacancies->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
