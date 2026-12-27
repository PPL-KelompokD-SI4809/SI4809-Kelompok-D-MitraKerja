@extends('layouts.app')

@section('title', 'Dashboard Perusahaan - MitraKerja')

@push('styles')
<style>
    .employer-home { overflow-wrap: anywhere; }
    .employer-home a:focus-visible, .employer-home summary:focus-visible {
        outline: 2px solid currentColor;
        outline-offset: 3px;
    }
    .employer-home .job-row { border-bottom: 1px solid #e1ebf9; padding: 1rem 0; }
    .employer-home .job-row:last-child { border-bottom: 0; padding-bottom: 0; }
    .employer-home .job-row a { display: inline-flex; min-height: 2rem; align-items: center; }
    @media (width < 40rem) {
        .employer-home .job-row { flex-direction: column; align-items: start; gap: 0; }
    }
    @media (width < 64rem) {
        .employer-home .column { display: contents; }
        .employer-home .company { order: -2; }
        .employer-home .create { order: -1; }
    }
</style>
@endpush

@section('content')
@php
    $panel = 'min-w-0 rounded-2xl border border-[#D9E5F7] bg-white';
    $link = 'text-sm font-semibold text-[#0059D4] hover:underline';
    $edit = route('employer.profile.edit');
    $all = route('kelola-lowongan.index');
@endphp
<div class="min-h-full bg-[#E8F0FC] text-[#0B1A30]">
    <div class="employer-home mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] lg:gap-6 lg:px-8 lg:pb-12">
        <div class="column flex min-w-0 flex-col gap-5">
            <section class="company {{ $panel }} overflow-hidden" aria-labelledby="company-name">
                <div class="relative h-[clamp(8.5rem,18vw,13.5rem)] overflow-hidden bg-linear-to-r from-[#0756D6] to-[#2878EA]" aria-hidden="true">
                    <span class="absolute -top-72 -left-30 size-110 rounded-full bg-[#246EFF]/50"></span>
                    <span class="absolute -top-57 right-[9%] size-96 rounded-full bg-[#9CCAFF]/20"></span>
                    <span class="absolute -right-16 -bottom-40 size-72 rounded-full bg-[#0B419A]/35"></span>
                </div>
                <div class="relative -mt-10 px-5 pb-6 sm:-mt-12 sm:px-7 sm:pb-7">
                    <div class="flex items-start justify-between gap-4">
                        <span aria-hidden="true" class="grid size-20 place-items-center rounded-full border-4 border-white bg-blue-100 text-2xl font-bold text-[#0059D4] shadow-sm sm:size-24">{{ $initials }}</span>
                        <a href="{{ $edit }}" aria-label="Kelola profil perusahaan" title="Kelola profil perusahaan"
                           class="mt-13 inline-grid size-11 place-items-center rounded-xl text-[#0059D4] hover:bg-blue-50 sm:mt-15">
                            @include('dashboard.profile-icon', ['icon' => 'edit'])
                        </a>
                    </div>
                    <h1 id="company-name" class="mt-3 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ $name }}</h1>
                    @if ($company)
                        <p class="mt-1 text-lg font-semibold">{{ $company->industry }}</p>
                        @if ($company->description)
                            <p class="mt-3 max-w-2xl leading-relaxed text-slate-700">{{ $company->description }}</p>
                        @endif
                        <p class="mt-2 text-sm text-slate-600">{{ $company->address }}</p>
                    @else
                        <p class="mt-3 text-slate-600">Tambahkan nama, bidang usaha, dan alamat perusahaan Anda.</p>
                        <a class="{{ $link }} mt-3 inline-flex" href="{{ $edit }}">Lengkapi profil perusahaan →</a>
                    @endif
                    <details class="mt-3">
                        <summary class="{{ $link }} cursor-pointer">Info Kontak</summary>
                        <dl class="mt-3 space-y-3 rounded-xl bg-slate-50 p-4 text-sm">
                            @foreach (['Nama akun' => $user->name, 'Email akun' => $user->email, 'Email perusahaan' => $company?->contact_email, 'Nomor telepon' => $company?->phone, 'Situs web' => $company?->website] as $label => $value)
                                @if (filled($value))
                                    <div><dt class="text-slate-600">{{ $label }}</dt><dd class="font-medium">{{ $value }}</dd></div>
                                @endif
                            @endforeach
                        </dl>
                    </details>
                </div>
            </section>

            <section class="{{ $panel }} p-5 sm:p-6">
                <h2 class="flex items-center gap-3 text-xl font-bold tracking-tight">
                    <span class="grid size-10 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => 'experience'])</span>
                    Lowongan aktif
                </h2>
                <div>
                    @forelse ($active as $job)
                        <div class="job-row flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <h3 class="font-bold">{{ $job->position }}</h3>
                                <p class="text-sm text-slate-600">{{ $job->location }}@if ($job->work_arrangement) · {{ $job->work_arrangement }}@endif</p>
                            </div>
                            <a class="{{ $link }}" href="{{ route('employer.vacancies.applications', $job->id) }}"
                               aria-label="{{ $job->applications_count }} pelamar untuk {{ $job->position }}">{{ $job->applications_count }} pelamar →</a>
                        </div>
                    @empty
                        <p class="mt-4 text-sm text-slate-600">Belum ada lowongan yang terbit.</p>
                    @endforelse
                </div>
                <a href="{{ $all }}" title="Lihat kandidat per lowongan" class="{{ $link }} mt-5 inline-flex">Lihat semua lowongan →</a>
            </section>

            <section class="{{ $panel }} p-5 sm:p-6">
                <h2 class="flex items-center gap-3 text-xl font-bold tracking-tight">
                    <span class="grid size-10 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => 'cv'])</span>
                    Draft lowongan
                </h2>
                <div>
                    @forelse ($drafts as $draft)
                        <div class="job-row flex flex-wrap items-center justify-between gap-2">
                            <h3 class="font-bold">{{ $draft->position ?: 'Lowongan tanpa judul' }}</h3>
                            <a class="{{ $link }}" href="{{ route('employer.drafts.edit', $draft->id) }}">Lanjutkan draft <span class="sr-only">{{ $draft->position }}</span>→</a>
                        </div>
                    @empty
                        <p class="mt-4 text-sm text-slate-600">Belum ada draft yang tersimpan.</p>
                    @endforelse
                </div>
                <a href="{{ route('employer.drafts.index') }}" class="{{ $link }} mt-5 inline-flex">Kelola draft lowongan →</a>
            </section>
        </div>

        <aside class="column flex min-w-0 flex-col gap-5">
            <section class="{{ $panel }} p-5 sm:p-6">
                <h2 class="text-xl font-bold tracking-tight">Status pengajuan</h2>
                @forelse ($submissions as $submission)
                    <div class="job-row">
                        <h3 class="mb-2 font-semibold">{{ $submission->position ?: 'Lowongan tanpa judul' }}</h3>
                        @include('employer.vacancies.status', ['status' => $submission->status])
                        <div class="mt-3">
                            <a class="{{ $link }}" href="{{ route('kelola-lowongan.show', $submission->id) }}">Lihat status <span class="sr-only">{{ $submission->position }}</span>→</a>
                        </div>
                    </div>
                @empty
                    <p class="mt-3 text-sm text-slate-600">Tidak ada pengajuan yang menunggu verifikasi atau perlu ditindaklanjuti.</p>
                @endforelse
                <a class="{{ $link }} mt-5 inline-flex" href="{{ $all }}">Semua pengajuan →</a>
            </section>
            <section class="create rounded-2xl bg-[#0055DF] p-5 text-white sm:p-6">
                <h2 class="text-2xl font-bold tracking-tight">Buat lowongan</h2>
                <p class="mt-2 text-sm leading-relaxed">Simpan sebagai draft sebelum diajukan ke admin.</p>
                <a class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#0059D4] hover:bg-blue-50" href="{{ route('employer.drafts.create') }}">
                    @include('dashboard.profile-icon', ['icon' => 'add'])
                    Buat lowongan
                </a>
            </section>
        </aside>
    </div>
</div>
@endsection
