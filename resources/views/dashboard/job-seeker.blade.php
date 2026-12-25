@extends('layouts.app')

@section('title', 'Profil Saya - MitraKerja')

@section('content')
@php
    $editProfile = route('jobseeker.profile.edit');
    $jobs = route('vacancies.search');
    $residenceLabel = $details?->residenceLabel();
    $preferences = $details?->job_preferences ?? [];
    $profileSections = $detailsAvailable ? [
        'preferences' => ['Preferensi Kerja', 'Posisi, lokasi tujuan, dan cara kerja yang Anda inginkan.', 'preferences', $preferences !== []],
        'skills' => [$sections['skills'][0], 'Keahlian, alat, atau teknologi yang Anda kuasai.', 'skills', filled($details?->skills)],
        'experience' => [$sections['experience'][0], 'Pekerjaan, magang, dan peran yang pernah Anda jalani.', 'experience', filled($details?->experience)],
        'education' => [$sections['education'][0], 'Institusi pendidikan, jenjang, dan jurusan Anda.', 'education', filled($details?->education)],
        ...collect([
            'certifications' => 'Sertifikat kompetensi, kursus, atau pelatihan yang pernah diikuti.',
            'projects' => 'Karya, proyek, dan keterampilan yang digunakan.',
            'languages' => 'Bahasa yang dikuasai beserta tingkat kemampuannya.',
            'activities' => 'Peran di organisasi atau kegiatan kerelawanan.',
        ])->only(array_keys($sections))->map(fn ($description, $key) => [$sections[$key][0], $description, $key, filled($details?->{$key})])->all(),
        'cv' => ['CV', 'Unggah CV dalam format PDF untuk melamar pekerjaan.', 'cv', $hasCv],
    ] : [];
    if (! $careerAvailable) {
        unset($profileSections['preferences']);
    }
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
                        <a href="{{ $editProfile }}#data-diri" data-intro-target="intro" aria-haspopup="dialog" aria-controls="profile-intro-dialog" aria-label="Edit data profil" title="Edit data profil"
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
                                class="mt-2 inline-flex min-h-10 cursor-pointer items-center rounded-lg text-sm font-semibold text-[#0059D4] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4">
                            Info Kontak
                        </button>
                    @endif
                    @if (session('status') || session('profile_contact_status'))
                        <p role="status" class="mt-3 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('profile_contact_status') ?? session('status') }}</p>
                    @endif
                    @if (session('profile_banner_status'))
                        <p role="status" class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800">{{ session('profile_banner_status') }}</p>
                    @endif
                </div>
            </section>

            @if ($profileSections !== [])
                <section class="{{ $panel }} flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:p-6" aria-labelledby="complete-profile-title">
                    <span class="grid size-12 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">
                        @include('dashboard.profile-icon', ['icon' => 'person'])
                    </span>
                    <div class="min-w-0 flex-1">
                        <h2 id="complete-profile-title" class="text-lg font-bold tracking-tight">Lengkapi profil karier Anda</h2>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600">Tambahkan keterampilan, riwayat, dan preferensi pekerjaan yang Anda cari.</p>
                    </div>
                    <a href="{{ $editProfile }}" data-section-open="choose" aria-haspopup="dialog" aria-controls="profile-sections-dialog"
                       class="{{ $action }} shrink-0 bg-[#0059D4] text-white hover:bg-[#0049B5]">Lengkapi Profil</a>
                </section>
            @endif

            @foreach ($profileSections as $key => [$title, $description, $icon, $filled])
                @if ($filled)
                    @php($editSection = isset($sections[$key]) ? route('jobseeker.profile.edit', ['edit' => $key]) : $editProfile)
                    <section id="profile-{{ $key }}" data-profile-saved-section class="{{ $panel }} scroll-mt-24 p-5 sm:p-6" aria-labelledby="profile-{{ $key }}-title">
                        <div class="flex items-center justify-between gap-3">
                            <div class="flex min-w-0 items-center gap-3">
                                <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => $icon])</span>
                                <h2 id="profile-{{ $key }}-title" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
                            </div>
                            <a href="{{ $editSection }}#{{ $key }}" aria-label="Ubah {{ $title }}" title="Ubah {{ $title }}"
                               @unless (isset($sections[$key])) data-section-open="{{ $key }}" aria-haspopup="dialog" aria-controls="profile-sections-dialog" @endunless
                               class="inline-grid size-11 shrink-0 place-items-center rounded-xl text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">
                                @include('dashboard.profile-icon', ['icon' => 'edit'])
                            </a>
                        </div>
                        @if (session('profile_detail_status.'.$key))
                            <p class="mt-3 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800" role="status">{{ session('profile_detail_status.'.$key) }}</p>
                        @endif
                        <div class="mt-4">
                            @if ($key === 'preferences')
                                @include('profile.preference-summary')
                            @elseif ($key === 'cv')
                                <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl border border-[#E1EBF9] bg-[#F8FBFF] px-4 py-3">
                                    <p class="text-sm font-semibold">CV tersimpan <span class="ml-1 text-xs font-medium text-slate-600">PDF</span></p>
                                    <a href="{{ route('jobseeker.profile.cv.download') }}" class="inline-flex min-h-9 items-center rounded-lg border border-blue-100 bg-white px-3 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">Unduh CV</a>
                                </div>
                            @else
                                @include('profile.saved-entries', ['savedItems' => $details->{$key}])
                            @endif
                        </div>
                    </section>
                @elseif (session('profile_detail_status.'.$key))
                    <p id="profile-{{ $key }}" class="scroll-mt-24 rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-medium text-emerald-800" role="status">{{ session('profile_detail_status.'.$key) }}</p>
                @endif
            @endforeach
        </div>

        <aside class="min-w-0 space-y-4 sm:space-y-5" aria-label="Lamaran dan lowongan">
            @if ($applicationsAvailable)
                @include('dashboard.application-status')
            @endif

            <section class="rounded-2xl bg-[#0056D4] p-5 text-white sm:p-6" aria-labelledby="jobs-title">
                <h2 id="jobs-title" class="text-2xl leading-tight font-bold tracking-tight">Temukan peluang kerja</h2>
                <p class="mt-2 text-sm leading-relaxed text-blue-50">Jelajahi lowongan aktif yang tersedia dan kirim lamaran Anda.</p>
                <a href="{{ $jobs }}" class="{{ $action }} mt-4 bg-white text-[#0055C8] hover:bg-blue-50">Cari Lowongan</a>
            </section>
        </aside>
    </div>
</div>
@include('profile.intro-dialog')
@if ($profileSections !== [])
    @include('profile.sections-dialog')
@endif
@endsection
