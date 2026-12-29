@extends('layouts.app')

@section('title', 'Lowongan Perusahaan - MitraKerja')

@section('content')
<div class="min-h-screen bg-slate-50 py-8 text-[#0B1A30] sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <a href="{{ route('dashboard.employer') }}" class="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-blue-700 link-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-700">
            @include('partials.chevron-left') Kembali ke dashboard
        </a>

        <header class="mt-5 mb-6 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Lowongan perusahaan</h1>
                <p class="mt-2 text-sm text-slate-600">Lihat draft dan status pengajuan lowongan perusahaan Anda.</p>
            </div>
            <a href="{{ route('employer.drafts.create') }}" class="inline-flex rounded-lg bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Buat draft</a>
        </header>

        @if ($vacancies === null)
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800" role="alert">
                <p>Daftar lowongan gagal dimuat.</p>
                <a href="{{ route('kelola-lowongan.index') }}" class="mt-2 inline-flex rounded-sm font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
            </div>
        @elseif ($vacancies->isEmpty())
            <section class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
                @if ($vacancies->total() === 0)
                    <h2 class="font-semibold">Belum ada lowongan</h2>
                    <p class="mt-2 text-sm text-slate-600">Draft yang Anda simpan akan tampil di sini.</p>
                @else
                    <h2 class="font-semibold">Halaman ini kosong</h2>
                    <a href="{{ route('kelola-lowongan.index') }}" class="mt-2 inline-flex items-center rounded-sm text-sm font-semibold text-blue-700 link-hover focus-visible:outline-2 focus-visible:outline-offset-4">@include('partials.chevron-left') Kembali ke halaman pertama</a>
                @endif
            </section>
        @else
            <ul class="space-y-3">
                @foreach ($vacancies as $vacancy)
                    @php($position = $vacancy->position ?: 'Lowongan tanpa judul')
                    <li class="flex flex-col items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div class="min-w-0 sm:flex-1">
                            <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
                                <h2 class="min-w-0 text-lg font-semibold break-words">{{ $position }}</h2>
                                @include('employer.vacancies.status', ['status' => $vacancy->status])
                            </div>
                            <p class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
                                <span class="min-w-0 break-words">{{ $vacancy->location ?: 'Lokasi belum diisi' }}</span>
                                @if ($vacancy->updated_at)
                                    <span>Diperbarui <time datetime="{{ $vacancy->updated_at->toIso8601String() }}">{{ $vacancy->updated_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY') }}</time></span>
                                @endif
                            </p>
                            @if ($note = $vacancy->decisionNote())
                                @php($noteTone = match ($vacancy->status) {
                                    \App\Models\JobVacancy::STATUS_REJECTED => 'text-red-700',
                                    \App\Models\JobVacancy::STATUS_NEEDS_REVISION => 'text-amber-800',
                                    \App\Models\JobVacancy::STATUS_APPROVED => 'text-green-800',
                                    default => 'text-slate-700',
                                })
                                <p class="mt-2 text-sm break-words {{ $noteTone }}">
                                    <span class="font-semibold">Catatan admin:</span> {{ \Illuminate\Support\Str::limit($note, 120) }}
                                </p>
                            @endif
                        </div>
                        <div class="flex flex-wrap items-center gap-4 sm:shrink-0">
                            @if ($vacancy->isPublished())
                                <a href="{{ route('employer.vacancies.applications', $vacancy->id) }}" aria-label="Lihat kandidat {{ $position }}" class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-lg border border-[#D9E5F7] px-3.5 text-sm font-semibold text-[#0059D4] transition-colors hover:border-blue-200 hover:bg-[#F5F9FF] focus-visible:outline-2 focus-visible:outline-offset-2">
                                    @include('dashboard.profile-icon', ['icon' => 'person']) Lihat kandidat
                                </a>
                            @endif
                            <a href="{{ route('kelola-lowongan.show', $vacancy->id) }}" aria-label="Lihat detail {{ $position }}" class="inline-flex shrink-0 items-center gap-2 rounded-sm text-sm font-semibold text-blue-700 link-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-700">
                                Lihat detail @include('partials.chevron-right')
                            </a>
                        </div>
                    </li>
                @endforeach
            </ul>
            @if ($vacancies->hasPages())
                <nav class="mt-6 flex flex-wrap items-center justify-between gap-3 text-sm" aria-label="Halaman daftar lowongan">
                    <p class="text-slate-600">Halaman {{ $vacancies->currentPage() }} dari {{ $vacancies->lastPage() }}</p>
                    <div class="flex flex-wrap gap-4">
                        @if ($vacancies->previousPageUrl())
                            <a href="{{ $vacancies->previousPageUrl() }}" rel="prev" class="inline-flex items-center gap-1 px-2 py-1 font-semibold text-blue-700 link-hover focus-visible:outline-2 focus-visible:outline-offset-4">@include('partials.chevron-left') Sebelumnya</a>
                        @endif
                        @if ($vacancies->nextPageUrl())
                            <a href="{{ $vacancies->nextPageUrl() }}" rel="next" class="inline-flex items-center gap-1 px-2 py-1 font-semibold text-blue-700 link-hover focus-visible:outline-2 focus-visible:outline-offset-4">Berikutnya @include('partials.chevron-right')</a>
                        @endif
                    </div>
                </nav>
            @endif
        @endif
    </div>
</div>
@endsection
