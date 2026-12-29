@extends('layouts.app')

@section('title', 'Dashboard Admin - MitraKerja')

@section('content')
<div class="min-h-full bg-[#E8F0FC] text-[#0B1A30]">
    <div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] lg:gap-6 lg:px-8 lg:pb-12">
        <div class="min-w-0 space-y-5">
            <header class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6">
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Dashboard admin</h1>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">Pantau pengajuan lowongan dan lanjutkan proses verifikasi.</p>
            </header>

            @if ($counts === null)
                <div role="alert" class="rounded-2xl border border-red-200 bg-white p-6 text-red-800">
                    <h2 class="font-semibold">Ringkasan pengajuan gagal dimuat</h2>
                    <p class="mt-2 text-sm">Terjadi kesalahan saat membaca data. Silakan coba lagi.</p>
                    <a href="{{ route('admin.dashboard') }}" class="mt-4 inline-block font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
                </div>
            @else
                <section aria-labelledby="summary-heading" class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="summary-heading" class="text-xl font-bold">Keputusan saya</h2>
                        <a href="{{ route('admin.vacancies.submissions', ['reviewer' => 'me']) }}" class="inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0055DF] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">Lihat keputusan saya @include('partials.chevron-right')</a>
                    </div>
                    <dl class="mt-4 grid grid-cols-1 gap-3 text-center sm:grid-cols-3">
                        @foreach ([
                            \App\Models\JobVacancy::STATUS_APPROVED => ['Disetujui', 'text-emerald-700'],
                            \App\Models\JobVacancy::STATUS_NEEDS_REVISION => ['Perlu perbaikan', 'text-amber-800'],
                            \App\Models\JobVacancy::STATUS_REJECTED => ['Ditolak', 'text-rose-700'],
                        ] as $status => [$label, $color])
                            <div class="rounded-xl border border-[#D9E5F7] bg-[#F8FBFF] p-4">
                                <dt class="text-sm font-medium text-slate-600">{{ $label }}</dt>
                                <dd class="mt-3 text-3xl font-bold tabular-nums {{ $color }}">{{ $counts[$status] ?? 0 }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </section>

                <section aria-labelledby="pending-heading" class="overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white">
                    <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4ECF8] px-5 py-5 sm:px-7">
                        <div>
                            <h2 id="pending-heading" class="text-xl font-bold">Menunggu verifikasi</h2>
                            <p class="mt-1 text-sm text-slate-600">{{ $pendingCount }} pengajuan dalam antrean bersama</p>
                        </div>
                        <a href="{{ route('admin.vacancies.queue') }}" class="inline-flex min-h-11 items-center gap-1.5 rounded-sm text-sm font-semibold text-[#0055DF] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">Lihat semua @include('partials.chevron-right')</a>
                    </div>
                    <div class="divide-y divide-[#E4ECF8]">
                        @forelse ($pending as $vacancy)
                            @include('admin.vacancies.submission-row')
                        @empty
                            <div class="px-5 py-12 text-center"><h3 class="font-semibold">Belum ada pengajuan untuk ditinjau</h3><p class="mt-2 text-sm text-slate-600">Pengajuan baru dari perusahaan akan muncul di sini.</p></div>
                        @endforelse
                    </div>
                </section>
            @endif
        </div>

        <aside class="min-w-0 space-y-5 lg:sticky lg:top-24 lg:max-h-[calc(100dvh-7rem)] lg:self-start lg:overflow-y-auto" aria-label="Verifikasi lowongan">
            <section class="rounded-2xl bg-[#0056D4] p-5 text-white sm:p-6" aria-labelledby="work-queue-heading">
                <h2 id="work-queue-heading" class="text-2xl font-bold tracking-tight">Antrean verifikasi</h2>
                <p class="mt-2 text-sm leading-relaxed text-blue-50">Periksa pengajuan baru dari pemberi kerja.</p>
                <a href="{{ route('admin.vacancies.queue') }}" class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#0055C8] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">
                    Buka antrean @include('partials.chevron-right')
                </a>
            </section>

            <section class="rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-6" aria-labelledby="reviewed-heading">
                <h2 id="reviewed-heading" class="text-lg font-bold">Daftar Pengajuan</h2>
                <p class="mt-2 text-sm leading-relaxed text-slate-600">Lihat hasil pengajuan yang sudah ditinjau.</p>
                <a href="{{ route('admin.vacancies.submissions') }}" class="mt-3 inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0055DF] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">
                    Lihat daftar pengajuan @include('partials.chevron-right')
                </a>
            </section>
        </aside>
    </div>
</div>
@endsection
