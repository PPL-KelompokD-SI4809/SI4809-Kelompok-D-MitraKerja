@extends('layouts.app')

@section('title', 'Cari Lowongan - MitraKerja')

@section('content')
<div class="bg-[#E8F0FC] py-10 sm:py-14">
    <div class="mx-auto max-w-5xl px-5 sm:px-8">
        <h1 class="text-3xl font-bold tracking-tight text-[#0B1A30] sm:text-4xl">Cari lowongan kerja</h1>
        <p class="mt-3 text-[#40547A]">Cari posisi atau perusahaan, lalu sesuaikan lokasi dan tipe kerja.</p>

        @php
            $fieldClass = 'h-12 w-full min-w-0 rounded-xl border border-[#C9D9F1] bg-white px-3 text-[#0B1A30] focus:outline-2 focus:outline-offset-2 focus:outline-[#0055DF]';
        @endphp
        <form action="{{ route('vacancies.search') }}" method="get" role="search"
              class="mt-6 rounded-2xl border border-[#D9E5F7] bg-white p-5 text-[#0B1A30] sm:p-6">
            @if ($errors->any())
                <p role="alert" class="mb-4 text-sm text-red-700">{{ $errors->first() }}</p>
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
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-xl font-semibold text-[#0B1A30]">{{ $hasFilters || $keyword !== '' ? 'Hasil pencarian' : 'Lowongan tersedia' }}</h2>
                @if ($hasFilters)
                    <a href="{{ route('vacancies.search', $keyword !== '' ? ['q' => $keyword] : []) }}" class="text-sm font-semibold text-[#0055DF] hover:underline">Hapus filter</a>
                @endif
            </div>
            <p class="mt-1 break-words text-sm text-[#40547A]">{{ $vacancies->total() }} lowongan{{ $keyword !== '' ? ' untuk “'.$keyword.'”' : '' }}</p>
            <div class="mt-5 space-y-3">
                @forelse ($vacancies as $vacancy)
                    <article class="break-words rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6">
                        <p class="text-sm text-[#40547A]">{{ $vacancy->employer?->companyProfile?->company_name ?? $vacancy->employer?->name ?? 'Perusahaan' }}</p>
                        <h3 class="mt-1 text-lg font-semibold text-[#0B1A30]">{{ $vacancy->position }}</h3>
                        <div class="mt-2 flex flex-wrap items-center gap-2 text-sm text-[#40547A]">
                            <span>{{ $vacancy->location ?: 'Lokasi tidak dicantumkan' }}</span>
                            @foreach ($vacancy->workTypeLabels() as $label)
                                <span class="rounded-lg bg-[#E8F2FF] px-3 py-1 font-medium text-[#164B91]">{{ $label }}</span>
                            @endforeach
                        </div>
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
        </div>
    </div>
</div>
@endsection
