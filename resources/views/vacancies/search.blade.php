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
            <h2 class="text-xl font-semibold text-[#0B1A30]">{{ $keyword !== '' ? 'Hasil pencarian' : 'Lowongan tersedia' }}</h2>
            <p class="mt-1 text-sm text-[#40547A]">{{ $vacancies->total() }} lowongan{{ $keyword !== '' ? ' untuk “'.$keyword.'”' : '' }}</p>
            <div class="mt-5 space-y-3">
                @forelse ($vacancies as $vacancy)
                    <article class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6">
                        <p class="text-sm text-[#40547A]">{{ $vacancy->employer?->companyProfile?->company_name ?? $vacancy->employer?->name ?? 'Perusahaan' }}</p>
                        <h3 class="mt-1 text-lg font-semibold text-[#0B1A30]">{{ $vacancy->position }}</h3>
                        <p class="mt-2 text-sm text-[#40547A]">{{ $vacancy->location ?: 'Lokasi tidak dicantumkan' }}@if ($vacancy->employment_type) · {{ $vacancy->employment_type }}@endif</p>
                    </article>
                @empty
                    <div class="rounded-2xl border border-[#D9E5F7] bg-white p-6 text-[#40547A]">
                        {{ $keyword !== '' ? 'Tidak ada lowongan yang cocok. Coba kata kunci lain.' : 'Belum ada lowongan yang tersedia saat ini.' }}
                    </div>
                @endforelse
            </div>
            <div class="mt-6">{{ $vacancies->links() }}</div>
        </div>
    </div>
</div>
@endsection
