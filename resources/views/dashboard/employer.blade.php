@extends('layouts.app')

@section('title', 'Dashboard Perusahaan - MitraKerja')

@section('content')
@php
    $panel = 'min-w-0 rounded-2xl border border-[#D9E5F7] bg-white';
    $link = 'inline-flex min-h-9 items-center gap-1.5 rounded-lg px-2 text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]';
    $button = 'inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xl border border-blue-100 bg-white px-3.5 py-2 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]';
    $iconTile = 'grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]';
    $empty = 'mt-4 rounded-xl border border-dashed border-[#CCDFF5] bg-[#F8FBFF] px-4 py-4 text-sm text-slate-600';
    $edit = route('employer.profile.edit');
    $all = route('kelola-lowongan.index');
    $newDraft = route('employer.drafts.create');
    $companyFields = array_filter([
        'Bidang usaha' => $company?->industry,
        'Alamat perusahaan' => $company?->address,
        'Situs web' => $company?->website,
    ], fn ($value) => filled($value));
@endphp

<div class="min-h-full bg-[#E8F0FC] text-[#0B1A30] [overflow-wrap:anywhere]">
    <div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] lg:gap-6 lg:px-8 lg:pb-12">
        <div class="contents lg:flex lg:min-w-0 lg:flex-col lg:gap-5">
            <section class="order-first {{ $panel }} overflow-hidden" aria-labelledby="company-name">
                @include('profile.banner-editor')
                <div class="relative -mt-10 px-5 pb-6 sm:-mt-12 sm:px-7 sm:pb-7">
                    <div class="flex items-start justify-between gap-4">
                        @include('profile.avatar-editor', ['photoFrom' => 'dashboard'])
                        <a href="{{ $edit }}" aria-label="Kelola profil perusahaan" title="Kelola profil perusahaan"
                           data-employer-dialog-target="employer-profile-dialog" aria-haspopup="dialog" aria-controls="employer-profile-dialog"
                           class="mt-13 inline-grid size-11 shrink-0 place-items-center rounded-xl text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4] sm:mt-15">
                            @include('dashboard.profile-icon', ['icon' => 'edit'])
                        </a>
                    </div>
                    <h1 id="company-name" class="mt-3 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ $name }}</h1>
                    @if ($companyFields !== [])
                        <dl class="mt-5 divide-y divide-[#E4EDF9] border-t border-[#E4EDF9] pt-4" aria-label="Informasi perusahaan">
                            @foreach ($companyFields as $label => $value)
                                <x-profile-summary-row :label="$label">
                                    @if ($label === 'Situs web' && preg_match('~^https?://~i', $value))
                                        <a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="inline-flex items-center rounded-sm text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">
                                            <span class="min-w-0">{{ $value }}</span> @include('partials.chevron-right')<span class="sr-only"> (buka di tab baru)</span>
                                        </a>
                                    @else
                                        <span class="whitespace-pre-line">{{ $value }}</span>
                                    @endif
                                </x-profile-summary-row>
                            @endforeach
                        </dl>
                    @endif
                    @if (filled($company?->description))
                        <div class="mt-4 border-t border-[#E4EDF9] pt-4">
                            <h2 class="text-base font-bold">Tentang perusahaan</h2>
                            <p class="mt-1.5 max-w-prose text-sm leading-relaxed whitespace-pre-line text-slate-700 sm:text-base">{{ $company->description }}</p>
                        </div>
                    @endif
                    <button type="button" data-employer-dialog-target="employer-contact-dialog" aria-haspopup="dialog" aria-controls="employer-contact-dialog"
                            class="{{ $link }} -ml-2 mt-3 cursor-pointer">Info Kontak @include('partials.chevron-right')</button>
                </div>
            </section>

            @unless ($company)
                <section class="{{ $panel }} flex flex-wrap items-center gap-3.5 p-5 sm:p-6" aria-labelledby="complete-company-title">
                    <span class="{{ $iconTile }}">@include('dashboard.profile-icon', ['icon' => 'building'])</span>
                    <div class="min-w-0 flex-1 basis-52">
                        <h2 id="complete-company-title" class="text-lg font-bold tracking-tight">Lengkapi Profil Perusahaan</h2>
                        <p class="mt-1 text-sm text-slate-600">Tambahkan nama, bidang usaha, dan alamat perusahaan Anda.</p>
                    </div>
                    <a href="{{ $edit }}" data-employer-dialog-target="employer-profile-dialog" aria-haspopup="dialog" aria-controls="employer-profile-dialog"
                       class="inline-flex min-h-11 items-center justify-center rounded-xl bg-[#0059D4] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">Lengkapi Profil</a>
                </section>
            @endunless

            <section class="{{ $panel }} p-5 sm:p-6" aria-labelledby="active-jobs-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="active-jobs-heading" class="flex items-center gap-3 text-xl font-bold tracking-tight">
                        <span class="{{ $iconTile }}">@include('dashboard.profile-icon', ['icon' => 'experience'])</span>
                        Lowongan Aktif
                    </h2>
                    @if ($active->isNotEmpty())
                        <a href="{{ $all }}" class="{{ $link }}">Kelola semua lowongan @include('partials.chevron-right')</a>
                    @endif
                </div>
                <div class="divide-y divide-[#E1EBF9]">
                    @forelse ($active as $job)
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-4 last:pb-0">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold">{{ $job->position ?: 'Lowongan tanpa judul' }}</h3>
                                @if ($job->location || $job->work_arrangement)
                                    <p class="mt-1 text-sm text-slate-600">{{ implode(' · ', array_filter([$job->location, $job->work_arrangement])) }}</p>
                                @endif
                            </div>
                            <a class="inline-flex min-h-10 shrink-0 items-center gap-2 rounded-xl bg-[#EAF3FF] px-3.5 py-2 text-sm font-semibold text-[#0049B5] transition-colors hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]"
                               href="{{ route('employer.vacancies.applications', $job->id) }}" aria-label="Lihat {{ $job->applications_count }} pelamar untuk {{ $job->position ?: 'lowongan tanpa judul' }}">
                                Lihat Pelamar
                                <span aria-hidden="true" @class(['inline-flex h-5 min-w-5 items-center justify-center rounded-full px-1 text-xs font-bold tabular-nums', 'bg-[#C32131] text-white' => $job->applications_count > 0, 'bg-white text-slate-600' => $job->applications_count === 0])>{{ $job->applications_count }}</span>
                            </a>
                        </div>
                    @empty
                        <div class="{{ $empty }}">
                            <p>Belum ada lowongan yang terbit.</p>
                            <a href="{{ $newDraft }}" class="{{ $link }} mt-1">Mulai buat lowongan @include('partials.chevron-right')</a>
                        </div>
                    @endforelse
                </div>
            </section>

            <section class="{{ $panel }} p-5 sm:p-6" aria-labelledby="draft-jobs-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="draft-jobs-heading" class="flex items-center gap-3 text-xl font-bold tracking-tight">
                        <span class="{{ $iconTile }}">@include('dashboard.profile-icon', ['icon' => 'cv'])</span>
                        Draft Lowongan
                    </h2>
                    <a href="{{ route('employer.drafts.index') }}" class="{{ $link }}">Kelola Draft @include('partials.chevron-right')</a>
                </div>
                <div class="divide-y divide-[#E1EBF9]">
                    @forelse ($drafts as $draft)
                        <div class="flex flex-wrap items-center justify-between gap-x-4 gap-y-2 py-4 last:pb-0">
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold">{{ $draft->position ?: 'Lowongan tanpa judul' }}</h3>
                                @if ($draft->updated_at)
                                    <p class="mt-1 text-xs text-slate-600">Diperbarui <time datetime="{{ $draft->updated_at->toIso8601String() }}">{{ $draft->updated_at->locale('id')->translatedFormat('j M Y, H.i') }}</time></p>
                                @endif
                            </div>
                            <a class="{{ $button }}" href="{{ route('employer.drafts.edit', $draft->id) }}">Lanjutkan Draft<span class="sr-only"> {{ $draft->position ?: 'lowongan tanpa judul' }}</span></a>
                        </div>
                    @empty
                        <p class="{{ $empty }}">Belum ada draft yang tersimpan.</p>
                    @endforelse
                </div>
            </section>
        </div>

        <aside class="contents lg:sticky lg:top-24 lg:flex lg:max-h-[calc(100dvh-7rem)] lg:min-w-0 lg:flex-col lg:gap-5 lg:self-start" aria-label="Aksi dan pengajuan lowongan">
            <section class="order-[-1] shrink-0 rounded-2xl bg-[#0056D4] p-5 text-white sm:p-6" aria-labelledby="create-job-heading">
                <h2 id="create-job-heading" class="text-xl leading-tight font-bold tracking-tight">Buat Lowongan</h2>
                <p class="mt-2 text-sm leading-relaxed text-blue-50">Simpan sebagai draft sebelum diajukan untuk verifikasi.</p>
                <a class="mt-4 inline-flex min-h-11 items-center gap-2 rounded-xl bg-white px-4 py-2 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white" href="{{ $newDraft }}">
                    @include('dashboard.profile-icon', ['icon' => 'add'])
                    Buat Lowongan
                </a>
            </section>
            <section class="{{ $panel }} flex min-h-0 flex-col p-5 sm:p-6" aria-labelledby="submission-status-heading">
                <h2 id="submission-status-heading" class="flex shrink-0 items-center gap-3 text-lg font-bold tracking-tight">
                    <span class="{{ $iconTile }}">@include('dashboard.profile-icon', ['icon' => 'about'])</span>
                    Status Pengajuan
                </h2>
                @if ($submissions->isNotEmpty())
                    <ul class="mt-2 divide-y divide-[#E4EDF9] lg:min-h-0 lg:overflow-y-auto">
                        @foreach ($submissions as $submission)
                            @php
                                $requiresRevision = $submission->status === \App\Models\JobVacancy::STATUS_NEEDS_REVISION;
                            @endphp
                            <li class="py-3 last:pb-0">
                                <h3 class="text-sm font-bold leading-snug">{{ $submission->position ?: 'Lowongan tanpa judul' }}</h3>
                                <div class="mt-2 flex flex-wrap items-center gap-x-3 gap-y-1">
                                    @include('employer.vacancies.status', ['status' => $submission->status])
                                    <a class="inline-flex min-h-9 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-[#0059D4]" href="{{ route('kelola-lowongan.show', $submission->id) }}{{ $requiresRevision ? '#catatan-pengajuan' : '' }}">
                                        {{ $requiresRevision ? 'Lihat Catatan' : 'Lihat Status' }} @include('partials.chevron-right')<span class="sr-only"> {{ $submission->position ?: 'lowongan tanpa judul' }}</span>
                                    </a>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @else
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">Tidak ada pengajuan yang menunggu verifikasi atau perlu ditindaklanjuti.</p>
                @endif
                <a href="{{ $all }}" class="mt-2 inline-flex min-h-10 shrink-0 items-center self-start rounded-lg text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">
                    Semua Pengajuan @include('partials.chevron-right')
                </a>
            </section>
        </aside>
    </div>
</div>
@include('profile.company-dialogs')
@endsection
