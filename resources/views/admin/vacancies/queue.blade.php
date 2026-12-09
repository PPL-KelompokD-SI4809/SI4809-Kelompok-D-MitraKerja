@extends('layouts.app')

@section('title', 'Antrean Lowongan - MitraKerja')

@section('content')
<div class="min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6 sm:py-14">
    <div class="mx-auto max-w-7xl">
        <header class="mb-8">
            <p class="text-sm font-semibold text-[#0055DF]">Admin MitraKerja</p>
            <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Antrean pengajuan lowongan</h1>
            <p class="mt-3 max-w-2xl leading-relaxed text-slate-600">Daftar lowongan yang menunggu verifikasi oleh admin.</p>
        </header>

        <section class="overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white" aria-labelledby="queue-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4ECF8] px-6 py-5 sm:px-8">
                <h2 id="queue-heading" class="text-lg font-semibold">Menunggu verifikasi</h2>
                <span class="rounded-full bg-[#E8F0FC] px-3 py-1 text-sm font-medium text-[#0055DF]">{{ $vacancies->total() }} lowongan</span>
            </div>

            @forelse ($vacancies as $vacancy)
                <article class="flex flex-col gap-3 border-b border-[#E4ECF8] px-6 py-6 last:border-0 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                    <div class="min-w-0">
                        <h3 class="break-words text-lg font-semibold">{{ $vacancy->position ?: 'Posisi belum diisi' }}</h3>
                        <p class="mt-1 break-words text-sm text-slate-600">{{ $vacancy->employer?->companyProfile?->company_name ?: ($vacancy->employer?->name ?: 'Perusahaan tidak tersedia') }}</p>
                        <p class="mt-2 text-sm text-slate-500">{{ $vacancy->location ?: 'Lokasi belum diisi' }} &middot; Diperbarui {{ $vacancy->updated_at->translatedFormat('d M Y, H:i') }}</p>
                    </div>
                    <span class="w-fit shrink-0 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800">Menunggu verifikasi</span>
                </article>
            @empty
                <div class="px-6 py-16 text-center sm:px-8">
                    <h3 class="text-lg font-semibold">Belum ada pengajuan</h3>
                    <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">Lowongan yang diajukan perusahaan untuk diverifikasi akan muncul di sini.</p>
                </div>
            @endforelse

            @if ($vacancies->hasPages())
                <div class="px-6 py-5 sm:px-8">{{ $vacancies->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
