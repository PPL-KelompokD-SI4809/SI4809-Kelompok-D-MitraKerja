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

        @if (session('success'))
            <div role="status" class="mb-6 rounded-2xl border border-green-200 bg-green-50 p-4 text-sm font-medium text-green-800">
                {{ session('success') }}
            </div>
        @endif

        @if (session('error'))
            <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-4 text-sm font-medium text-red-800">
                {{ session('error') }}
            </div>
        @endif

        <section class="overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white" aria-labelledby="queue-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4ECF8] px-6 py-5 sm:px-8">
                <h2 id="queue-heading" class="text-lg font-semibold">Menunggu verifikasi</h2>
                @if ($vacancies !== null)
                    <span class="rounded-full bg-[#E8F0FC] px-3 py-1 text-sm font-medium text-[#0055DF]">{{ $vacancies->total() }} lowongan</span>
                @else
                    <span class="rounded-full bg-red-50 px-3 py-1 text-sm font-medium text-red-700">Gagal memuat</span>
                @endif
            </div>

            @if ($vacancies === null)
                <div class="m-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800 sm:m-8" role="alert">
                    <p class="font-semibold">Antrean pengajuan gagal dimuat.</p>
                    <p class="mt-1">Terjadi kesalahan saat membaca daftar pengajuan. Silakan coba beberapa saat lagi.</p>
                    <a href="{{ route('admin.vacancies.queue') }}" class="mt-3 inline-flex rounded-sm font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
                </div>
            @elseif ($vacancies->isEmpty())
                <div class="px-6 py-16 text-center sm:px-8">
                    @if ($vacancies->total() === 0)
                        <h3 class="text-lg font-semibold">Belum ada pengajuan</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">Lowongan yang diajukan perusahaan untuk diverifikasi akan muncul di sini.</p>
                    @else
                        <h3 class="text-lg font-semibold">Halaman ini kosong</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">Nomor halaman melebihi jumlah antrean yang tersedia.</p>
                        <a href="{{ route('admin.vacancies.queue') }}" class="mt-3 inline-flex rounded-sm text-sm font-semibold text-[#0055DF] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4">Kembali ke halaman pertama</a>
                    @endif
                </div>
            @else
                @foreach ($vacancies as $vacancy)
                    @php($position = $vacancy->position ?: 'Posisi belum diisi')
                    @php($workType = $vacancy->workTypeSummary())
                    <article class="flex flex-col gap-3 border-b border-[#E4ECF8] px-6 py-6 last:border-0 sm:flex-row sm:items-center sm:justify-between sm:px-8">
                        <div class="min-w-0">
                            <h3 class="break-words text-lg font-semibold">{{ $position }}</h3>
                            <p class="mt-1 break-words text-sm text-slate-600">{{ $vacancy->employer?->companyProfile?->company_name ?: ($vacancy->employer?->name ?: 'Perusahaan tidak tersedia') }}</p>
                            <p class="mt-2 text-sm text-slate-500">
                                {{ $vacancy->location ?: 'Lokasi belum diisi' }}
                                @if ($workType)
                                    &middot; {{ $workType }}
                                @endif
                                @if ($vacancy->updated_at)
                                    &middot; Diperbarui {{ $vacancy->updated_at->translatedFormat('d M Y, H:i') }}
                                @endif
                            </p>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 sm:shrink-0">
                            <span class="w-fit shrink-0 rounded-full bg-amber-50 px-3 py-1.5 text-sm font-medium text-amber-800">Menunggu verifikasi</span>
                            @if (Route::has('admin.vacancies.show'))
                                <a href="{{ route('admin.vacancies.show', array_filter(['id' => $vacancy->id, 'page' => $vacancies->currentPage() > 1 ? $vacancies->currentPage() : null])) }}" aria-label="Lihat detail {{ $position }}" class="inline-flex shrink-0 items-center gap-1 rounded-sm text-sm font-semibold text-[#0055DF] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0055DF]">
                                    Lihat detail <span aria-hidden="true">&rarr;</span>
                                </a>
                            @endif
                            @if (Route::has('admin.vacancies.approve'))
                                <form method="POST" action="{{ route('admin.vacancies.approve', $vacancy->id) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex cursor-pointer items-center rounded-lg bg-[#0055DF] px-4 py-2 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0055DF]">
                                        Setujui
                                    </button>
                                </form>
                            @endif
                        </div>
                    </article>
                @endforeach
            @endif

            @if ($vacancies !== null && $vacancies->hasPages())
                <div class="px-6 py-5 sm:px-8">{{ $vacancies->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
