@extends('layouts.app')

@section('title', 'Daftar Kandidat - MitraKerja')

@section('content')
@php
    $statuses = \App\Enums\ApplicationStatus::cases();
    $activeFilters = $filters ?? [];
    $invalidApplication = (int) session('invalid_candidate_application', 0);
    $showPageErrors = $errors->any() && ! $applications->contains('id', $invalidApplication);
@endphp

<div class="min-h-full bg-[#E8F0FC] text-[#0B1A30]">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:pb-12">
        <a href="{{ $vacancy ? route('kelola-lowongan.show', $vacancy->id) : route('kelola-lowongan.index') }}"
           class="inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">
            @include('partials.chevron-left') {{ $vacancy ? 'Kembali ke detail lowongan' : 'Kembali ke daftar lowongan' }}
        </a>

        <header class="mt-3 rounded-2xl border border-[#D9E5F7] bg-white px-5 py-5 sm:px-7 sm:py-6">
            <p class="text-sm font-semibold text-[#0059D4]">Daftar Kandidat</p>
            <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-2">
                <h1 class="min-w-0 text-2xl font-bold tracking-tight [overflow-wrap:anywhere] sm:text-3xl">
                    {{ $vacancy?->position ?: 'Kandidat lowongan' }}
                </h1>
                @if ($vacancy)
                    @include('employer.vacancies.status', ['status' => $vacancy->status])
                @endif
            </div>
            @if ($vacancy)
                <p class="mt-2 text-sm text-slate-600">
                    {{ $vacancy->location ?: 'Lokasi belum diisi' }}
                    @if ($workType = $vacancy->workTypeSummary()) &middot; {{ $workType }} @endif
                </p>
            @endif
        </header>

        @if ($showPageErrors)
            <div role="alert" class="mt-5 rounded-xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                <p class="font-semibold">Gagal memperbarui tahap seleksi</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($loadError)
            <section role="alert" class="mt-5 rounded-2xl border border-red-200 bg-white p-5 text-red-800">
                <h2 class="font-semibold">Gagal Memuat Daftar Kandidat</h2>
                <p class="mt-1 text-sm">{{ $loadError }}</p>
                <a href="{{ route('employer.vacancies.applications', $vacancyId) }}" class="mt-3 inline-flex items-center gap-2 rounded-sm text-sm font-semibold transition-colors hover:text-red-950 focus-visible:outline-2 focus-visible:outline-offset-4">
                    Muat Ulang @include('partials.chevron-right')
                </a>
            </section>
        @else
            <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(15rem,19rem)] lg:gap-6">
                <section class="min-w-0 space-y-4" aria-label="Daftar kandidat pelamar">
                    <div class="rounded-2xl border border-[#D9E5F7] bg-white px-5 py-4 sm:px-6">
                        <form method="GET" action="{{ route('employer.vacancies.applications', $vacancyId) }}" aria-label="Filter kandidat"
                              class="listing-filters flex flex-wrap items-end gap-3">
                            @include('partials.filter-select', [
                                'name' => 'period', 'label' => 'Tanggal lamaran (WIB)',
                                'options' => ['' => 'Semua waktu'] + $periodOptions,
                            ])
                            @include('partials.filter-select', [
                                'name' => 'status', 'label' => 'Tahap seleksi',
                                'options' => ['' => 'Semua tahap'] + array_combine(
                                    \App\Enums\ApplicationStatus::values(),
                                    array_map(fn ($status) => $status->label(), $statuses),
                                ),
                            ])
                            <button type="submit" class="min-h-11 cursor-pointer rounded-lg bg-[#0059D4] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">Terapkan filter</button>
                            @if ($activeFilters !== [])
                                <a href="{{ route('employer.vacancies.applications', $vacancyId) }}" class="inline-flex min-h-11 items-center rounded-sm px-2 text-sm font-semibold text-[#0059D4] transition-colors hover:text-[#00449f] focus-visible:outline-2 focus-visible:outline-offset-2">Reset filter</a>
                            @endif
                        </form>
                    </div>
                    @if ($applications->isNotEmpty())
                        <p class="px-1 text-sm text-slate-600">Menampilkan {{ $applications->firstItem() }}–{{ $applications->lastItem() }} dari {{ $applications->total() }} kandidat{{ $activeFilters !== [] ? ' yang cocok' : '' }}</p>
                    @endif
                    @forelse ($applications as $application)
                        @include('employer.vacancies.candidate-card')
                    @empty
                        <div class="rounded-2xl border border-[#D9E5F7] bg-white p-9 text-center">
                            <span class="mx-auto grid size-11 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]" aria-hidden="true">
                                @include('dashboard.profile-icon', ['icon' => 'person'])
                            </span>
                            @if ($applications->total() > 0)
                                <h2 class="mt-3 font-semibold">Halaman ini kosong</h2>
                                <a href="{{ route('employer.vacancies.applications', ['vacancy' => $vacancyId, ...$activeFilters]) }}" class="mt-2 inline-flex items-center text-sm font-semibold text-[#0059D4] link-hover">
                                    @include('partials.chevron-left') Kembali ke halaman pertama
                                </a>
                            @elseif ($activeFilters !== [])
                                <h2 class="mt-3 font-semibold">Tidak ada kandidat yang cocok</h2>
                                <p class="mt-1 text-sm text-slate-600">Coba tanggal lamaran atau tahap seleksi lain.</p>
                            @else
                                <h2 class="mt-3 font-semibold">Belum ada kandidat yang melamar</h2>
                                <p class="mt-1 text-sm text-slate-600">Lamaran baru untuk lowongan ini akan tampil di sini.</p>
                            @endif
                        </div>
                    @endforelse
                    @if ($applications->hasPages())
                        <div>{{ $applications->links() }}</div>
                    @endif
                </section>

                <aside class="min-w-0 rounded-2xl border border-[#D9E5F7] bg-white p-5 lg:sticky lg:top-24" aria-labelledby="selection-summary-title">
                    <div class="flex items-center justify-between gap-3">
                        <h2 id="selection-summary-title" class="text-base font-bold">Ringkasan seleksi</h2>
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-[#E5EFFF] text-[#0059D4]" aria-hidden="true">
                            @include('dashboard.profile-icon', ['icon' => 'about'])
                        </span>
                    </div>
                    <dl class="mt-4">
                        <div class="grid min-h-12 grid-cols-[minmax(0,1fr)_4rem] items-center gap-3 rounded-xl bg-[#F3F7FD] px-3.5">
                            <dt class="text-sm font-semibold">Total Kandidat</dt>
                            <dd class="text-center text-lg font-bold tabular-nums">{{ $statusCounts['total'] ?? 0 }}</dd>
                        </div>
                        @foreach ($statuses as $status)
                            <div class="grid min-h-12 grid-cols-[minmax(0,1fr)_4rem] items-center gap-3 border-b border-slate-100 px-3.5 last:border-0">
                                <dt><span class="inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $status->badgeClass() }}">{{ $status->label() }}</span></dt>
                                <dd class="text-center text-sm font-semibold tabular-nums">{{ $statusCounts[$status->value] ?? 0 }}</dd>
                            </div>
                        @endforeach
                    </dl>
                </aside>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    @include('partials.enhance-select')
    document.querySelectorAll('[data-candidate-status-select], [data-filter-select]').forEach(wrap => enhanceVacancySelect(wrap));
</script>
@endpush
