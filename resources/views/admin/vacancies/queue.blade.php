@extends('layouts.app')

@php
    $reviewed = $reviewed ?? false;
    $pageTitle = $reviewed ? 'Daftar Pengajuan' : 'Antrean pengajuan lowongan';
    $listRoute = $reviewed ? 'admin.vacancies.submissions' : 'admin.vacancies.queue';
    $activeFilters = $filters ?? [];
@endphp

@section('title', $pageTitle.' - MitraKerja')

@section('content')
<div class="min-h-screen bg-[#E8F0FC] px-4 py-6 text-[#0B1A30] sm:px-6 sm:py-8 lg:px-8 lg:pb-12">
    <div class="mx-auto max-w-7xl">
        <a href="{{ route('admin.dashboard') }}" class="inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0055DF] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">
            @include('partials.chevron-left') Kembali ke Beranda
        </a>
        <header class="mt-4 mb-6">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $pageTitle }}</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">{{ $reviewed
                ? 'Lihat hasil verifikasi pengajuan yang sudah ditinjau.'
                : 'Tinjau pengajuan lowongan yang masih menunggu verifikasi.' }}</p>
        </header>

        <x-listing-filters :action="route($listRoute)" :label="$reviewed ? 'Filter daftar pengajuan' : 'Filter antrean verifikasi'" :active="$activeFilters !== []">
            @if ($reviewed)
                <div class="min-w-44 max-w-sm flex-1">
                    <label for="submission-company" class="mb-1.5 block text-sm font-semibold">Nama perusahaan</label>
                    <input id="submission-company" name="company" type="search" maxlength="255" value="{{ $activeFilters['company'] ?? '' }}" placeholder="Cari nama perusahaan"
                           class="min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                </div>
            @endif
            @include('partials.filter-select', [
                'name' => 'period',
                'label' => $reviewed ? 'Tanggal keputusan (WIB)' : 'Tanggal pengajuan (WIB)',
                'options' => ['' => 'Semua waktu'] + array_map(fn ($option) => $option['label'], $periodOptions),
            ])
            @if ($reviewed)
                @include('partials.filter-select', [
                    'name' => 'status', 'label' => 'Status', 'width' => 'min-w-36',
                    'options' => ['' => 'Semua status'] + array_combine($statusOptions, array_map(fn ($status) => \App\Models\JobVacancy::statusMeta($status)['label'], $statusOptions)),
                ])
                @include('partials.filter-select', [
                    'name' => 'reviewer', 'label' => 'Diverifikasi oleh',
                    'options' => ['' => 'Semua', 'me' => 'Oleh saya'], 'width' => 'min-w-32',
                ])
            @else
                @include('partials.filter-select', [
                    'name' => 'order', 'label' => 'Urutan',
                    'options' => ['' => 'Terlama dulu', 'newest' => 'Terbaru dulu'],
                ])
            @endif
        </x-listing-filters>

        <section class="overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white" aria-labelledby="queue-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4ECF8] px-5 py-4 sm:px-7">
                <h2 id="queue-heading" class="text-lg font-semibold">{{ $reviewed ? 'Sudah ditinjau' : 'Menunggu verifikasi' }}</h2>
                @if ($vacancies !== null)
                    <span class="rounded-full bg-[#E8F0FC] px-3 py-1 text-sm font-medium text-[#0055DF]">{{ $vacancies->total() }} lowongan</span>
                @endif
            </div>

            @if ($vacancies === null)
                <div class="m-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-800 sm:m-7" role="alert">
                    <p class="font-semibold">{{ $reviewed ? 'Daftar pengajuan gagal dimuat.' : 'Antrean pengajuan gagal dimuat.' }}</p>
                    <a href="{{ route($listRoute, $activeFilters) }}" class="mt-2 inline-flex rounded-sm font-semibold link-hover focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
                </div>
            @elseif ($vacancies->isEmpty())
                <div class="px-5 py-12 text-center sm:px-7">
                    @if ($vacancies->total() === 0 && $activeFilters !== [])
                        <h3 class="font-semibold">Tidak ada pengajuan yang cocok</h3>
                        <p class="mt-2 text-sm text-slate-600">Coba pilih periode atau status yang lain.</p>
                    @elseif ($vacancies->total() === 0)
                        <h3 class="font-semibold">{{ $reviewed ? 'Belum ada pengajuan yang ditinjau' : 'Belum ada pengajuan' }}</h3>
                        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600">{{ $reviewed
                            ? 'Pengajuan yang disetujui, perlu perbaikan, atau ditolak akan muncul di sini.'
                            : 'Lowongan yang diajukan perusahaan untuk diverifikasi akan muncul di sini.' }}</p>
                    @else
                        <h3 class="font-semibold">Halaman ini kosong</h3>
                        <a href="{{ route($listRoute, $activeFilters) }}" class="mt-3 inline-flex items-center rounded-sm text-sm font-semibold text-[#0055DF] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">@include('partials.chevron-left') Kembali ke halaman pertama</a>
                    @endif
                </div>
            @else
                <div class="divide-y divide-[#E4ECF8]">
                    @foreach ($vacancies as $vacancy)
                        @include('admin.vacancies.submission-row', ['listPage' => $vacancies->currentPage(), 'allowApproval' => ! $reviewed])
                    @endforeach
                </div>
            @endif

            @if ($vacancies !== null && $vacancies->hasPages())
                <div class="border-t border-[#E4ECF8] px-5 py-4 sm:px-7">{{ $vacancies->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection

@push('scripts')
<script>
    @include('partials.enhance-select')
    document.querySelectorAll('[data-filter-select]').forEach(wrap => enhanceVacancySelect(wrap));
</script>
@endpush
