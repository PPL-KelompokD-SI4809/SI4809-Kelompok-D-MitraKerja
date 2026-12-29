@extends('layouts.app')

@section('title', 'Profil Saya - MitraKerja')

@section('content')
@php
    $jobs = route('vacancies.search');
    $residenceLabel = $details?->residenceLabel();
    $preferences = $details?->job_preferences ?? [];
    $panel = 'min-w-0 rounded-2xl border border-[#D9E5F7] bg-white';
    $action = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2';
@endphp

<div class="min-h-full bg-[#E8F0FC] text-[#0B1A30]">
    <div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] lg:gap-6 lg:px-8 lg:pb-12">
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <section class="{{ $panel }} overflow-hidden" aria-labelledby="profile-name">
                @include('profile.banner-editor')

                <div class="relative -mt-10 px-5 pb-6 sm:-mt-12 sm:px-7 sm:pb-7">
                    <div class="flex items-start justify-between gap-4">
                        @include('profile.avatar-editor', ['photoFrom' => 'dashboard'])
                        <a href="{{ route('dashboard.job_seeker', ['edit' => 'intro']) }}" data-intro-target="intro" aria-haspopup="dialog" aria-controls="profile-intro-dialog" aria-label="Edit data profil" title="Edit data profil"
                           class="mt-13 inline-grid size-11 shrink-0 place-items-center rounded-xl text-[#0059D4] hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4] sm:mt-15">
                            @include('dashboard.profile-icon', ['icon' => 'edit'])
                        </a>
                    </div>
                    <div class="mt-3 flex flex-wrap items-baseline gap-x-2.5 gap-y-1 [overflow-wrap:anywhere]">
                        <h1 id="profile-name" class="min-w-0 text-3xl leading-tight font-bold tracking-tight sm:text-4xl">{{ $user->name }}</h1>
                        @if (filled($details?->pronouns))
                            <span class="min-w-0 text-sm font-medium text-slate-600">({{ $details->pronouns }})</span>
                        @endif
                    </div>
                    <p class="mt-1 text-base font-medium [overflow-wrap:anywhere] sm:text-lg">{{ $details?->headline ?? 'Pencari Kerja' }}</p>
                    @if (filled($details?->about))
                        <p class="mt-3 max-w-2xl text-sm leading-relaxed whitespace-pre-line text-slate-700 [overflow-wrap:anywhere] sm:text-base">{{ $details->about }}</p>
                    @endif
                    @if (filled($residenceLabel))
                        <p class="mt-2 text-sm text-slate-600 [overflow-wrap:anywhere]">{{ $residenceLabel }}</p>
                    @endif
                    @if ($contactAvailable)
                        <button type="button" data-intro-target="contact" aria-haspopup="dialog" aria-controls="profile-intro-dialog"
                                class="mt-2 inline-flex min-h-10 cursor-pointer items-center rounded-lg text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">
                            Info Kontak
                            @include('partials.chevron-right')
                        </button>
                    @endif
                </div>
            </section>

            @if ($profileSections !== [])
                @include('profile.career-match')
                <section class="{{ $panel }} flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6" aria-labelledby="complete-profile-title">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">
                        @include('dashboard.profile-icon', ['icon' => 'person'])
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="complete-profile-title" class="text-lg font-bold tracking-tight">Lengkapi profil karier Anda</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Tambahkan keterampilan, riwayat, dan preferensi pekerjaan yang Anda cari.</p>
                    </div>
                    <a href="{{ route('dashboard.job_seeker', ['edit' => 'choose']) }}" data-section-open="choose" aria-haspopup="dialog" aria-controls="profile-sections-dialog"
                       class="{{ $action }} shrink-0 bg-[#0059D4] text-white hover:bg-[#0049B5]">Lengkapi Profil</a>
                </section>
            @endif

            @foreach ($profileSections as $key => [$title, $description, $icon, $filled])
                @if ($filled)
                    <section id="profile-{{ $key }}" data-profile-saved-section class="{{ $panel }} scroll-mt-24 p-5 sm:p-6" aria-labelledby="profile-{{ $key }}-title">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => $icon])</span>
                                <h2 id="profile-{{ $key }}-title" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
                            </div>
                            <a href="{{ route('dashboard.job_seeker', ['edit' => $key]) }}" aria-label="Ubah {{ $title }}" title="Ubah {{ $title }}"
                               aria-haspopup="dialog"
                               @if (isset($sections[$key])) data-open-editor="edit" aria-controls="{{ $key }}-editor"
                               @else data-section-open="{{ $key }}" aria-controls="profile-sections-dialog" @endif
                               class="inline-grid size-11 shrink-0 place-items-center rounded-xl text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">
                                @include('dashboard.profile-icon', ['icon' => 'edit'])
                            </a>
                        </div>
                        <div class="mt-4 border-t border-[#E4EDF9] pt-4">
                            @if ($key === 'preferences')
                                @include('profile.preference-summary')
                            @elseif ($key === 'cv')
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E1EBF9] bg-[#F8FBFF] px-4 py-3">
                                    <p class="text-sm font-semibold">CV tersimpan <span class="ml-1 text-xs font-medium text-slate-600">PDF</span></p>
                                    <div class="flex flex-wrap items-center gap-2">
                                        <a href="{{ route('jobseeker.profile.cv.preview') }}" target="_blank" rel="noopener"
                                           class="inline-flex min-h-9 items-center rounded-lg bg-[#0059D4] px-3 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2">
                                            Lihat CV <span class="sr-only">(buka di tab baru)</span>
                                        </a>
                                        <a href="{{ route('jobseeker.profile.cv.download') }}" download class="inline-flex min-h-9 items-center rounded-lg border border-blue-100 bg-white px-3 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">Unduh CV</a>
                                    </div>
                                </div>
                            @else
                                @include('profile.saved-entries', ['savedItems' => $details->{$key}])
                            @endif
                        </div>
                    </section>
                @endif
            @endforeach
        </div>

        <aside class="flex min-w-0 flex-col gap-4 self-start sm:gap-5 lg:sticky lg:top-24 lg:max-h-[calc(100dvh-7rem)]" aria-label="Lamaran dan lowongan">
            @if ($applicationsAvailable)
                @include('dashboard.application-status')
            @endif

            <section class="shrink-0 rounded-2xl bg-[#0056D4] p-5 text-white sm:p-6" aria-labelledby="jobs-title">
                <h2 id="jobs-title" class="text-xl leading-tight font-bold tracking-tight">Temukan peluang kerja</h2>
                <p class="mt-2 text-sm leading-relaxed text-blue-50">Jelajahi lowongan aktif yang sesuai dengan minat Anda.</p>
                <a href="{{ $jobs }}" class="{{ $action }} mt-4 bg-white text-[#0055C8] hover:bg-blue-50">Cari Lowongan</a>
            </section>
        </aside>
    </div>
</div>
@include('profile.intro-dialog')
@if ($profileSections !== [])
    @include('profile.sections-dialog')
@endif
@foreach ($sections as $key => [$title, $fields])
    @if (filled($details?->{$key}) || ($profilePanel ?? null) === $key || $errors->getBag($key)->any())
        @include('profile.detail-editor')
    @endif
@endforeach
@endsection
