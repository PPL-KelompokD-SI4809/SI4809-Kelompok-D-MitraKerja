@extends('layouts.app')

@section('title', 'Status Lamaran Saya - MitraKerja')

@section('content')
@php
    $listUrl = route('jobseeker.applications.status.index');
    $activeFilters = $filters;
    $statuses = \App\Enums\ApplicationStatus::cases();
    $totalApplications = $statusCounts->sum();
    $currentPage = $totalApplications ? $applications->currentPage() : 1;
@endphp

<div data-jobseeker-applications class="bg-[#E8F0FC] text-[#0B1A30]">
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:pb-12">
        <header class="mb-5">
            <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Status Lamaran Saya</h1>
        </header>

        <dl aria-label="Ringkasan seluruh lamaran" class="mb-5 grid grid-cols-2 gap-3 text-center sm:grid-cols-3 lg:grid-cols-6">
            <div class="rounded-xl border border-[#C6DCFA] bg-[#F5F9FF] p-4">
                <dt class="inline-flex rounded-full border border-transparent px-2.5 py-0.5 text-sm font-semibold text-[#0059D4]">Total lamaran</dt>
                <dd class="mt-2 text-2xl font-bold tabular-nums">{{ $totalApplications }}</dd>
            </div>
            @foreach ($statuses as $status)
                <div class="rounded-xl border border-[#D9E5F7] bg-white p-4">
                    <dt class="inline-flex rounded-full px-2.5 py-0.5 text-sm font-semibold {{ $status->badgeClass() }}">{{ $status->label() }}</dt>
                    <dd class="mt-2 text-2xl font-bold tabular-nums">{{ $statusCounts[$status->value] ?? 0 }}</dd>
                </div>
            @endforeach
        </dl>

        @if ($totalApplications)
            <x-listing-filters :action="$listUrl" label="Filter lamaran" :active="$activeFilters !== []">
                @include('partials.filter-select', [
                    'name' => 'period', 'label' => 'Tanggal lamaran (WIB)',
                    'options' => ['' => 'Semua waktu'] + array_map(fn ($option) => $option['label'], \App\Support\ListingPeriod::OPTIONS),
                ])
                @include('partials.filter-select', [
                    'name' => 'status', 'label' => 'Tahap seleksi',
                    'options' => ['' => 'Semua tahap'] + array_combine(
                        \App\Enums\ApplicationStatus::values(),
                        array_map(fn ($status) => $status->label(), $statuses),
                    ),
                ])
            </x-listing-filters>
        @endif

        <section class="rounded-2xl border border-[#D9E5F7] bg-white" aria-labelledby="applications-list-heading">
            <div class="flex flex-wrap items-center justify-between gap-3 border-b border-[#E4ECF8] px-5 py-4 sm:px-7">
                <h2 id="applications-list-heading" class="text-lg font-semibold">Daftar lamaran</h2>
                @if ($activeFilters !== [] && $totalApplications)
                    <span class="rounded-full bg-[#E8F0FC] px-3 py-1 text-sm font-medium text-[#0055DF]">{{ $applications->total() }} lamaran cocok</span>
                @endif
            </div>

            @if ($applications->isEmpty())
                <div class="px-5 py-11 text-center sm:py-14">
                    <span class="mx-auto grid size-11 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]" aria-hidden="true">@include('dashboard.profile-icon', ['icon' => 'cv'])</span>
                    @if (! $totalApplications)
                        <h3 class="mt-3 font-bold">Belum ada lamaran yang dikirim.</h3>
                        <p class="mt-1 text-sm text-slate-600">Lamaran yang Anda kirim akan muncul di sini.</p>
                    @elseif ($applications->total() === 0)
                        <h3 class="mt-3 font-bold">Tidak ada lamaran yang cocok</h3>
                        <p class="mt-1 text-sm text-slate-600">Coba pilih tanggal lamaran atau tahap seleksi lain.</p>
                    @else
                        <h3 class="mt-3 font-bold">Halaman ini kosong</h3>
                        <a href="{{ route('jobseeker.applications.status.index', $filters) }}" class="mt-2 inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">@include('partials.chevron-left') Kembali ke halaman pertama</a>
                    @endif
                </div>
            @else
                <ul class="divide-y divide-[#E4EDF9]">
                    @foreach ($applications as $application)
                        @php
                            $meta = $application->statusMeta();
                            $vacancy = $application->jobVacancy;
                            $position = $vacancy?->position ?: 'Lowongan';
                            $companyName = $vacancy?->employer?->companyProfile?->company_name ?: ($vacancy?->employer?->name ?: 'Perusahaan');
                            $timestamp = $application->status_updated_at ?? $application->submitted_at ?? $application->created_at;
                            $detailParams = ['id' => $application->id, ...$filters] + ($currentPage > 1 ? ['page' => $currentPage] : []);
                        @endphp
                        <li class="grid items-center gap-x-5 gap-y-3 px-5 py-4 sm:px-7 lg:grid-cols-[minmax(0,1fr)_auto]">
                            <div class="flex min-w-0 items-start gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-[#E5EFFF] text-[#0059D4]" aria-hidden="true">@include('dashboard.profile-icon', ['icon' => 'experience'])</span>
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1.5">
                                        <h3 class="min-w-0 font-bold [overflow-wrap:anywhere]">{{ $position }}</h3>
                                        <span class="inline-flex rounded-full px-2.5 py-1 text-xs font-semibold {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
                                    </div>
                                    <p class="mt-1 flex flex-wrap gap-x-3 gap-y-1 text-sm text-slate-600 [overflow-wrap:anywhere]">
                                        <span>{{ $companyName }}</span>
                                        @if ($vacancy?->location)
                                            <span>{{ $vacancy->location }}</span>
                                        @endif
                                    </p>
                                    @if ($timestamp)
                                        <p class="mt-1 text-xs text-slate-600">
                                            {{ $application->hasStatusUpdate() ? 'Diperbarui' : 'Dikirim' }}
                                            @include('jobseeker.applications.time', ['timestamp' => $timestamp])
                                        </p>
                                    @endif
                                </div>
                            </div>
                            <div>
                                <a href="{{ route('jobseeker.applications.status.show', $detailParams) }}"
                                   aria-label="Lihat Detail {{ $position }}"
                                   class="inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">
                                    Lihat Detail @include('partials.chevron-right')
                                </a>
                            </div>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($totalApplications && $applications->hasPages())
                <div class="border-t border-[#E4EDF9] px-5 py-4 sm:px-7">{{ $applications->links() }}</div>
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
