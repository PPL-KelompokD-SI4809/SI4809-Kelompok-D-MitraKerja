@extends('layouts.app')

@section('title', 'Dashboard Admin - MitraKerja')

@section('content')
<div class="min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6 sm:py-14">
    <div class="mx-auto max-w-7xl">
        <header class="mb-8 flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between">
            <div>
                <p class="text-sm font-semibold text-[#0055DF]">Admin MitraKerja</p>
                <h1 class="mt-2 text-3xl font-bold tracking-tight sm:text-4xl">Dashboard admin</h1>
                <p class="mt-3 max-w-2xl leading-relaxed text-slate-600">Pantau pengajuan lowongan dan lanjutkan proses verifikasi.</p>
            </div>
            <a href="{{ route('admin.vacancies.queue') }}" class="inline-flex min-h-11 items-center justify-center rounded-lg bg-[#0055DF] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0055DF]">Buka antrean verifikasi <span aria-hidden="true" class="ml-2">&rarr;</span></a>
        </header>

        @if ($counts === null)
            <div role="alert" class="rounded-2xl border border-red-200 bg-white p-6 text-red-800">
                <h2 class="font-semibold">Ringkasan pengajuan gagal dimuat</h2>
                <p class="mt-2 text-sm">Terjadi kesalahan saat membaca data. Silakan coba lagi.</p>
                <a href="{{ route('admin.dashboard') }}" class="mt-4 inline-block font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
            </div>
        @else
            <section aria-labelledby="summary-heading">
                <h2 id="summary-heading" class="text-xl font-bold">Ringkasan pengajuan</h2>
                <p class="mt-1 text-sm text-slate-600">Jumlah berdasarkan status lowongan saat ini.</p>
                <dl class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
                    @foreach ([
                        \App\Models\JobVacancy::STATUS_PENDING_VERIFICATION => ['Menunggu verifikasi', 'text-[#0055DF]'],
                        \App\Models\JobVacancy::STATUS_APPROVED => ['Disetujui', 'text-emerald-700'],
                        \App\Models\JobVacancy::STATUS_NEEDS_REVISION => ['Perlu perbaikan', 'text-amber-800'],
                        \App\Models\JobVacancy::STATUS_REJECTED => ['Ditolak', 'text-rose-700'],
                    ] as $status => [$label, $color])
                        <div class="rounded-xl border border-[#D9E5F7] bg-white p-4 sm:p-5">
                            <dt class="text-sm font-medium text-slate-600">{{ $label }}</dt>
                            <dd class="mt-3 text-3xl font-bold {{ $color }}">{{ $counts[$status] ?? 0 }}</dd>
                        </div>
                    @endforeach
                </dl>
            </section>

            <section aria-labelledby="pending-heading" class="mt-8 overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white">
                <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4ECF8] px-5 py-5 sm:px-7">
                    <div><h2 id="pending-heading" class="text-xl font-bold">Menunggu verifikasi</h2><p class="mt-1 text-sm text-slate-600">Pengajuan yang paling lama diperbarui ditampilkan lebih dulu.</p></div>
                    <a href="{{ route('admin.vacancies.queue') }}" class="inline-flex min-h-11 items-center rounded-sm text-sm font-semibold text-[#0055DF] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4">Lihat semua &rarr;</a>
                </div>
                @forelse ($pending as $vacancy)
                    <article class="flex flex-col gap-3 border-b border-[#E4ECF8] px-5 py-5 last:border-0 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                        <div class="min-w-0">
                            <h3 class="break-words font-semibold">{{ $vacancy->position ?: 'Posisi belum diisi' }}</h3>
                            <p class="mt-1 break-words text-sm text-slate-600">{{ $vacancy->employer?->companyProfile?->company_name ?: ($vacancy->employer?->name ?: 'Perusahaan tidak tersedia') }} &middot; {{ $vacancy->location ?: 'Lokasi belum diisi' }}</p>
                            @if ($vacancy->updated_at)<p class="mt-1 text-xs text-slate-500">Diperbarui {{ $vacancy->updated_at->translatedFormat('d M Y, H:i') }}</p>@endif
                        </div>
                        <a href="{{ route('admin.vacancies.show', $vacancy->id) }}" class="inline-flex min-h-11 items-center self-start rounded-sm text-sm font-semibold text-[#0055DF] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4" aria-label="Lihat detail {{ $vacancy->position ?: 'pengajuan' }}">Lihat detail &rarr;</a>
                    </article>
                @empty
                    <div class="px-5 py-12 text-center"><h3 class="font-semibold">Belum ada pengajuan untuk ditinjau</h3><p class="mt-2 text-sm text-slate-600">Pengajuan baru dari perusahaan akan muncul di sini.</p></div>
                @endforelse
            </section>
        @endif
    </div>
</div>
@endsection
