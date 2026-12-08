@extends('layouts.app')

@section('title', 'Detail Lowongan - MitraKerja')

@section('content')
<div class="min-h-screen bg-slate-50 py-8 text-[#0B1A30] sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <a href="{{ route('kelola-lowongan.index') }}" class="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-blue-700 hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-700">
            <span aria-hidden="true">←</span> Kembali ke daftar lowongan
        </a>

        @if ($vacancy === null)
            <h1 class="mt-5 mb-6 text-2xl font-bold tracking-tight sm:text-3xl">Detail lowongan</h1>
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800" role="alert">
                <p>Detail lowongan gagal dimuat.</p>
                <a href="{{ route('kelola-lowongan.show', request()->route('id')) }}" class="mt-2 inline-flex rounded-sm font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
            </div>
        @else
            <header class="mt-5 mb-6 flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="min-w-0 text-2xl font-bold tracking-tight break-words sm:text-3xl">{{ $vacancy->position ?: 'Lowongan tanpa judul' }}</h1>
                        @include('employer.vacancies.status', ['status' => $vacancy->status])
                    </div>
                    <p class="mt-2 text-sm break-words text-slate-600">{{ $vacancy->location ?: 'Lokasi belum diisi' }}</p>
                </div>
                @if ($vacancy->status === 'draft')
                    <a href="{{ route('employer.drafts.edit', $vacancy->id) }}" class="inline-flex rounded-lg bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Lanjutkan draft</a>
                @endif
            </header>

            <section class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="vacancy-details">
                <h2 id="vacancy-details" class="text-xl font-semibold">Informasi pekerjaan</h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-semibold">Tipe pekerjaan</dt>
                        <dd class="mt-1 break-words text-slate-600">{{ $vacancy->employment_type ?: 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold">Sistem kerja</dt>
                        <dd class="mt-1 break-words text-slate-600">{{ $vacancy->work_arrangement ?: 'Belum diisi' }}</dd>
                    </div>
                </dl>

                @foreach (['description' => 'Deskripsi pekerjaan', 'requirements' => 'Persyaratan lainnya', 'qualifications' => 'Kualifikasi lainnya'] as $field => $label)
                    @if ($vacancy->{$field})
                        <div>
                            <h3 class="font-semibold">{{ $label }}</h3>
                            <p class="mt-2 text-sm leading-relaxed break-words whitespace-pre-wrap text-slate-600">{{ $vacancy->{$field} }}</p>
                        </div>
                    @endif
                @endforeach
            </section>
        @endif
    </div>
</div>
@endsection
