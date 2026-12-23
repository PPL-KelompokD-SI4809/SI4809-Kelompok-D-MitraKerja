@extends('layouts.app')

@section('title', 'Cari Lowongan - MitraKerja')

@section('content')
<div class="bg-[#E8F0FC] py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-5 sm:px-8">
        <h1 class="text-3xl font-bold tracking-tight text-[#0B1A30] sm:text-4xl">Cari lowongan kerja</h1>
        <p class="mt-3 text-[#40547A]">Cari posisi atau perusahaan, lalu sesuaikan lokasi dan tipe kerja.</p>

        @php
            $fieldClass = 'h-12 w-full min-w-0 rounded-xl border border-[#C9D9F1] bg-white px-3 text-[#0B1A30] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]';
            $filterFields = array_flip(['q', 'location', 'employment_type', 'work_arrangement']);
            $filterErrors = array_merge(...array_values(array_intersect_key($errors->messages(), $filterFields)));
            $applicationErrors = array_merge(...array_values(array_diff_key($errors->messages(), $filterFields)));
        @endphp
        <form action="{{ route('vacancies.search') }}" method="get" role="search"
              class="mt-6 rounded-2xl border border-[#D9E5F7] bg-white p-5 text-[#0B1A30] sm:p-6">
            @if ($filterErrors !== [])
                <p role="alert" class="mb-4 text-sm text-red-700">{{ $filterErrors[0] }}</p>
            @endif
            <label for="vacancy-search" class="sr-only">Cari posisi, kata kunci, atau perusahaan</label>
            <div class="flex items-center gap-3">
                <input id="vacancy-search" name="q" type="search" maxlength="100" value="{{ $keyword }}"
                       placeholder="Posisi, kata kunci, atau perusahaan" class="{{ $fieldClass }} flex-1">
                <button type="submit" class="inline-flex h-12 cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0055DF] px-5 font-semibold text-white hover:bg-[#0046B7] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF] sm:px-8">
                    <svg class="hidden size-5 sm:block" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                        <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>
                    </svg>
                    Cari
                </button>
            </div>
            <div class="mt-4 grid gap-4 md:grid-cols-3">
                <div class="min-w-0">
                    <label for="vacancy-location" class="mb-2 block text-sm font-semibold">Lokasi</label>
                    <input id="vacancy-location" name="location" type="search" maxlength="255" list="vacancy-locations"
                           value="{{ $filters['location'] ?? '' }}" placeholder="Semua lokasi" class="{{ $fieldClass }}">
                    <datalist id="vacancy-locations">
                        @foreach ($locations as $location)
                            <option value="{{ $location }}"></option>
                        @endforeach
                    </datalist>
                </div>
                @foreach (['employment_type' => ['Tipe pekerjaan', 'Semua tipe', $employmentTypes], 'work_arrangement' => ['Sistem kerja', 'Semua sistem', $workArrangements]] as $field => [$label, $placeholder, $options])
                    <div class="min-w-0">
                        <label for="{{ $field }}" class="mb-2 block text-sm font-semibold">{{ $label }}</label>
                        <select id="{{ $field }}" name="{{ $field }}" class="{{ $fieldClass }} cursor-pointer">
                            <option value="">{{ $placeholder }}</option>
                            @foreach ($options as $option)
                                <option value="{{ $option }}" @selected(($filters[$field] ?? '') === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    </div>
                @endforeach
            </div>
        </form>

        <div class="mt-8" aria-live="polite">
            @if (session('status'))
                <div role="status" class="mb-5 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-900">
                    <p class="font-semibold">{{ session('status') }}</p>
                    <p class="mt-1 text-emerald-800">Status awal lamaran: Dikirim. Lamaran Anda telah tercatat di sistem.</p>
                </div>
            @endif

            @if ($applicationErrors !== [])
                <div role="alert" class="mb-5 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900">
                    <p class="font-semibold">Lamaran tidak dapat dikirim:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($applicationErrors as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($loadFailed)
                <h2 class="text-xl font-semibold text-[#0B1A30]">{{ $keyword !== '' ? 'Hasil pencarian' : 'Lowongan tersedia' }}</h2>
                <div class="mt-5 rounded-2xl border border-red-200 bg-white p-6 text-red-800" role="alert">
                    <p>Daftar lowongan gagal dimuat. Coba lagi beberapa saat lagi.</p>
                    <a href="{{ route('vacancies.search', $filters) }}" class="mt-3 inline-flex font-semibold underline">Muat ulang</a>
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 class="text-xl font-semibold text-[#0B1A30]">{{ $hasFilters || $keyword !== '' ? 'Hasil pencarian' : 'Lowongan tersedia' }}</h2>
                    @if ($hasFilters || $keyword !== '')
                        <a href="{{ route('vacancies.search', $keyword !== '' ? ['q' => $keyword] : []) }}" class="text-sm font-semibold text-[#0055DF] hover:underline">Hapus filter</a>
                    @endif
                </div>
                <p class="mt-1 text-sm text-[#40547A]">{{ $vacancies->total() }} lowongan{{ $keyword !== '' ? ' untuk “'.$keyword.'”' : '' }}</p>
                <div class="mt-5 space-y-3">
                    @forelse ($vacancies as $vacancy)
                    @php
                        $existingApplication = isset($appliedApplications) ? $appliedApplications->get($vacancy->id) : null;
                        $statusMeta = $existingApplication?->statusMeta();
                        $match = $vacancyMatches[$vacancy->id] ?? null;
                        $requiredMatch = $match['required_skills'] ?? null;
                    @endphp
                    <article class="break-words rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                            <div class="min-w-0">
                                <p class="text-sm text-[#40547A]">{{ $vacancy->employer?->companyProfile?->company_name ?? $vacancy->employer?->name ?? 'Perusahaan' }}</p>
                                <h3 class="mt-1 text-lg font-semibold text-[#0B1A30]">
                                    <a href="{{ route('vacancies.show', $vacancy->id) }}" class="hover:text-[#0055DF] hover:underline">{{ $vacancy->position }}</a>
                                </h3>
                                <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-[#40547A]">
                                    <span>{{ $vacancy->location ?: 'Lokasi tidak dicantumkan' }}</span>
                                    @foreach ($vacancy->workTypeLabels() as $label)
                                        <span class="rounded-lg bg-[#E8F2FF] px-3 py-1 font-medium text-[#164B91]">{{ $label }}</span>
                                    @endforeach
                                </div>
                                @if ($requiredMatch !== null && $requiredMatch['matched'] !== null)
                                    <p class="mt-3 text-sm font-semibold text-[#164B91]">
                                        {{ count($requiredMatch['matched']) }} dari {{ $requiredMatch['total'] }} keterampilan wajib tercantum di profilmu
                                    </p>
                                @elseif ($match !== null && collect($match)->contains(fn ($group) => $group['matched'] !== null))
                                    <a href="{{ route('vacancies.show', $vacancy->id) }}#vacancy-match-heading" class="mt-3 inline-block text-sm font-semibold text-[#164B91] hover:underline">
                                        Lihat kecocokan dengan profilmu
                                    </a>
                                @elseif ($match !== null && collect($match)->contains(fn ($group) => $group['total'] > 0))
                                    <p class="mt-3 text-sm text-[#40547A]">Kecocokan belum dapat dihitung dari profilmu.</p>
                                @endif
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
                        @if ($hasFilters)
                            Tidak ada lowongan yang cocok. Ubah atau hapus filter untuk memperluas pencarian.
                        @else
                            {{ $keyword !== '' ? 'Tidak ada lowongan yang cocok. Coba kata kunci lain.' : 'Belum ada lowongan yang tersedia saat ini.' }}
                        @endif
                    </div>
                @endforelse
            </div>
                <div class="mt-6">{{ $vacancies->links() }}</div>
            @endif
        </div>
    </div>
</div>
@endsection
