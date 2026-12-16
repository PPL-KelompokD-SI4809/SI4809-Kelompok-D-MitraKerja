@extends('layouts.app')

@section('title', 'Profil Saya - MitraKerja')

@section('content')
@php
    $editProfile = route('jobseeker.profile.edit');
    $jobs = route('vacancies.search');
    $profileSections = ['experience', 'education', 'skills'];
    $initials = Illuminate\Support\Str::of($user->name)->squish()->explode(' ')
        ->take(2)->map(fn ($part) => Illuminate\Support\Str::substr($part, 0, 1))->implode('');
    $needsDetails = $detailsAvailable && (! $details?->experience || ! $details?->education || ! $details?->skills);
    $missingCv = $detailsAvailable && ! $hasCv;
    $profileAction = $needsDetails || $missingCv ? 'Lengkapi Profil' : 'Edit Profil';
    $panel = 'min-w-0 rounded-2xl border border-[#D9E5F7] bg-white';
    $action = 'inline-flex min-h-11 items-center justify-center gap-2 rounded-xl px-4 py-2 text-sm font-semibold transition-colors';
@endphp

<div class="h-full bg-[#E8F0FC] text-[#0B1A30]">
    <div class="mx-auto grid max-w-7xl gap-5 px-4 py-6 sm:px-6 sm:py-8 lg:grid-cols-[minmax(0,7fr)_minmax(0,3fr)] lg:gap-6 lg:px-8 lg:pb-12">
        <div class="min-w-0 space-y-4 sm:space-y-5">
            <section class="{{ $panel }} overflow-hidden" aria-labelledby="profile-name">
                <div class="relative h-29 overflow-hidden bg-linear-to-r from-[#0756D6] to-[#2878EA] sm:h-38" aria-hidden="true">
                    <span class="absolute -top-72 -left-30 size-110 rounded-full bg-[#246EFF]/50"></span>
                    <span class="absolute -top-57 right-[9%] size-96 rounded-full bg-[#9CCAFF]/20"></span>
                    <span class="absolute -right-16 -bottom-40 size-72 rounded-full bg-[#0B419A]/35"></span>
                </div>

                <div class="relative px-5 pb-6 sm:px-7 sm:pb-7">
                    <div class="-mt-11 grid size-22 place-items-center rounded-full border-4 border-white bg-[#DBEAFE] text-3xl font-bold uppercase text-[#0059D4] sm:-mt-13 sm:size-26"
                         aria-hidden="true">{{ $initials }}</div>
                    <h1 id="profile-name" class="mt-3 text-3xl leading-tight font-bold tracking-tight [overflow-wrap:anywhere] sm:text-4xl">{{ $user->name }}</h1>
                    <p class="mt-1 text-base font-medium sm:text-lg">Pencari Kerja</p>
                    <p class="mt-1 text-sm text-slate-600 [overflow-wrap:anywhere] sm:text-base">{{ $user->email }}</p>
                    <div class="mt-5 flex flex-wrap gap-2.5">
                        <a href="{{ $editProfile }}" class="{{ $action }} bg-[#0059D4] text-white hover:bg-[#0049B5]">{{ $profileAction }}</a>
                        <a href="{{ route('jobseeker.applications.status.index') }}" class="{{ $action }} border border-[#0062E3] text-[#0055C8] hover:bg-blue-50">Lamaran Saya</a>
                        <a href="{{ $jobs }}" class="{{ $action }} border border-[#0062E3] text-[#0055C8] hover:bg-blue-50">Lihat Lowongan</a>
                    </div>
                </div>
            </section>

            @if ($applicationsAvailable ?? false)
                <section class="{{ $panel }} p-5 sm:p-7" aria-labelledby="application-status-heading">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <h2 id="application-status-heading" class="text-xl font-bold tracking-tight">Status Lamaran Saya</h2>
                        <a href="{{ route('jobseeker.applications.status.index') }}" class="text-sm font-semibold text-[#0055C8] hover:underline">Lihat semua</a>
                    </div>

                    @if ($applications->isEmpty())
                        <p class="mt-3 text-sm text-slate-600">Belum ada lamaran yang dikirim.</p>
                    @else
                        <ul class="mt-3 divide-y divide-[#E4EDF9]">
                            @foreach ($applications as $application)
                                @php
                                    $meta = $application->statusMeta();
                                    $vacancy = $application->jobVacancy;
                                    $companyName = $vacancy?->employer?->companyProfile?->company_name
                                        ?? $vacancy?->employer?->name
                                        ?? 'Perusahaan';
                                @endphp
                                <li class="flex flex-col gap-2 py-3.5 first:pt-1 last:pb-0 sm:flex-row sm:items-center sm:justify-between">
                                    <div class="min-w-0">
                                        <a href="{{ route('jobseeker.applications.status.show', $application->id) }}" class="font-bold text-[#0B1A30] hover:text-[#0055C8] hover:underline">
                                            {{ $vacancy?->position ?? 'Lowongan' }}
                                        </a>
                                        <p class="text-sm text-slate-600">{{ $companyName }}</p>
                                        <p class="mt-1 text-xs text-slate-500">
                                            @if ($application->hasStatusUpdate())
                                                Diperbarui {{ $application->status_updated_at->timezone(config('app.timezone'))->format('d M Y, H:i') }}
                                            @else
                                                Lamaran terkirim, belum ada pembaruan dari perusahaan.
                                            @endif
                                        </p>
                                    </div>
                                    <span class="inline-flex w-fit shrink-0 items-center rounded-full px-3 py-1 text-xs font-semibold {{ $meta['badge_class'] }}">
                                        {{ $meta['label'] }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endif

            @if ($missingCv)
                <section class="{{ $panel }} p-5 sm:p-7" aria-labelledby="next-step">
                    <h2 id="next-step" class="text-xl font-bold tracking-tight">Disarankan untuk Anda</h2>
                    <div class="mt-4 flex gap-3 rounded-xl border border-[#D9E5F7] bg-[#FAFCFF] p-4 sm:gap-4 sm:p-5">
                        <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-amber-100 text-amber-800">
                            @include('dashboard.profile-icon', ['icon' => 'cv'])
                        </span>
                        <div>
                            <h3 class="font-bold">Lengkapi profil dengan CV terbaru</h3>
                            <p class="mt-1 text-sm leading-relaxed text-slate-600">Simpan CV dalam format PDF agar mudah diperbarui saat dibutuhkan.</p>
                            <a href="{{ $editProfile }}#cv" class="{{ $action }} mt-3 bg-[#FFC629] text-[#302300] hover:bg-amber-300">Unggah CV</a>
                        </div>
                    </div>
                </section>
            @endif

            @foreach ($profileSections as $key)
                @php
                    [$title, $fields] = $sections[$key];
                    $entries = $details?->{$key} ?? [];
                    $entryFields = array_keys($fields);
                @endphp
                <section class="{{ $panel }} p-5 sm:p-7" aria-labelledby="summary-{{ $key }}">
                    <div class="flex items-center justify-between gap-2">
                        <h2 id="summary-{{ $key }}" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
                        @if ($detailsAvailable)
                            <a href="{{ $editProfile }}#{{ $key }}" aria-label="{{ $entries ? 'Edit' : 'Tambah' }} {{ $title }}"
                               class="grid size-11 shrink-0 place-items-center rounded-lg text-[#0055C8] hover:bg-blue-50">
                                @include('dashboard.profile-icon', ['icon' => $entries ? 'edit' : 'add'])
                            </a>
                        @endif
                    </div>
                    @if (! $detailsAvailable)
                        <p class="mt-3 text-sm text-slate-600">Bagian ini belum tersedia.</p>
                    @elseif (! $entries)
                        <p class="mt-3 text-sm text-slate-600">Belum ada {{ strtolower($title) }} yang ditambahkan.</p>
                    @elseif ($key === 'skills')
                        <ul class="mt-3 flex flex-wrap gap-2" aria-label="Daftar keterampilan">
                            @foreach ($entries as $entry)
                                <li class="max-w-full rounded-full border border-[#CFDFF8] bg-[#F5F9FF] px-3.5 py-1.5 text-sm font-semibold text-[#164B91] [overflow-wrap:anywhere]">{{ $entry['name'] }}</li>
                            @endforeach
                        </ul>
                    @else
                        <ul class="mt-1 divide-y divide-[#E4EDF9]">
                            @foreach ($entries as $entry)
                                <li class="flex items-start gap-3 py-4 last:pb-0">
                                    <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0062E3]">
                                        @include('dashboard.profile-icon', ['icon' => $key])
                                    </span>
                                    <div class="min-w-0 [overflow-wrap:anywhere]">
                                        <p class="font-bold">{{ $entry[$key === 'experience' ? $entryFields[1] : $entryFields[0]] }}</p>
                                        <p class="mt-0.5 text-sm text-slate-600">{{ $entry[$key === 'experience' ? $entryFields[0] : $entryFields[1]] }}</p>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        <aside class="min-w-0 space-y-4 sm:space-y-5" aria-label="Akses cepat profil">
            <section class="{{ $panel }} p-5 sm:p-6" aria-labelledby="document-title">
                <div class="flex items-center gap-3">
                    <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0062E3]">
                        @include('dashboard.profile-icon', ['icon' => 'cv'])
                    </span>
                    <h2 id="document-title" class="text-lg font-bold tracking-tight">Dokumen CV</h2>
                </div>
                <p class="mt-3 text-sm text-slate-600">{{ ! $detailsAvailable ? 'Fitur CV belum tersedia.' : ($hasCv ? 'CV PDF sudah tersimpan.' : 'CV belum diunggah.') }}</p>
                @if ($detailsAvailable)
                    <div class="mt-2 flex flex-wrap items-center gap-x-4">
                        @if ($hasCv)
                            <a href="{{ route('jobseeker.profile.cv.download') }}" class="py-2.5 text-sm font-semibold text-[#0055C8] hover:underline">Unduh CV</a>
                        @endif
                        <a href="{{ $editProfile }}#cv" class="py-2.5 text-sm font-semibold text-[#0055C8] hover:underline">{{ $hasCv ? 'Kelola CV' : 'Unggah CV' }}</a>
                    </div>
                @endif
            </section>

            <section class="rounded-2xl bg-[#0056D4] p-5 text-white sm:p-6" aria-labelledby="jobs-title">
                <h2 id="jobs-title" class="text-2xl leading-tight font-bold tracking-tight">Temukan peluang <span class="text-[#FFCF43]">kerja</span></h2>
                <p class="mt-2 text-sm leading-relaxed text-blue-50">Jelajahi lowongan aktif yang tersedia dan kirim lamaran Anda.</p>
                <a href="{{ $jobs }}" class="{{ $action }} mt-4 bg-white text-[#0055C8] hover:bg-blue-50">Cari Lowongan</a>
            </section>
        </aside>
    </div>
</div>
@endsection
