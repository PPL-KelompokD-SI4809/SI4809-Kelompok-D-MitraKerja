@extends('layouts.app')

@section('title', 'Lengkapi Profil - MitraKerja')

@section('content')
@php
    $residenceLabel = $details?->residenceLabel();
@endphp
<div class="min-h-full bg-[#E8F0FC] text-[#0B1A30]" data-job-seeker-editor>
    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:pb-12">
        <a href="{{ route('dashboard.job_seeker') }}" class="inline-flex items-center gap-2 rounded-md text-sm font-semibold text-[#0059D4] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4">
            <span aria-hidden="true">←</span> Kembali ke dashboard
        </a>

        <header class="mt-4 overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white">
            <div class="bg-linear-to-r from-[#0756D6] to-[#2878EA] px-5 py-7 text-white sm:px-8 sm:py-9">
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">Lengkapi Profil</h1>
                <p class="mt-2 max-w-xl text-sm leading-relaxed text-blue-50 sm:text-base">Kelola data diri, riwayat, dan CV Anda untuk melamar pekerjaan.</p>
            </div>
        </header>

        <div class="mt-5 grid items-start gap-5 lg:grid-cols-[minmax(0,17rem)_minmax(0,1fr)] lg:gap-7">
            <aside class="min-w-0 rounded-2xl border border-[#D9E5F7] bg-white p-5 lg:sticky lg:top-24">
                <div class="flex items-center gap-4 lg:block">
                    @include('profile.avatar-editor', ['photoFrom' => 'profile'])
                    <div class="min-w-0 lg:mt-3">
                        <p class="[overflow-wrap:anywhere]">
                            <span class="font-bold">{{ $user->name }}</span>
                            @if (filled($details?->pronouns))
                                <span class="text-sm text-slate-600">({{ $details->pronouns }})</span>
                            @endif
                        </p>
                        <p class="mt-0.5 text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $details?->headline ?? 'Pencari Kerja' }}</p>
                        @if (filled($residenceLabel))
                            <p class="mt-1.5 text-xs text-slate-600 [overflow-wrap:anywhere]">{{ $residenceLabel }}</p>
                        @endif
                    </div>
                </div>
                <nav aria-label="Bagian profil" class="mt-4 flex flex-wrap gap-1 border-t border-[#E1EBF9] pt-3 lg:flex-col">
                    @foreach (['data-diri' => ['Data Diri', 'person'], 'about' => ['Tentang Saya', 'about'], 'preferences' => ['Preferensi Kerja', 'experience'], 'cv' => ['CV', 'cv']] + collect($sections)->map(fn ($section, $key) => [$section[0], $key])->all() as $anchor => [$label, $icon])
                        <a href="#{{ $anchor }}" class="inline-flex items-center gap-2 rounded-lg px-2.5 py-2 text-sm font-semibold text-slate-700 hover:bg-blue-50 hover:text-[#0059D4] focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                            <span class="text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => $icon])</span>{{ $label }}
                        </a>
                    @endforeach
                </nav>
            </aside>

            <div class="min-w-0 space-y-4">
                <section id="data-diri" class="scroll-mt-24 rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-7" aria-labelledby="data-diri-title">
                    <div class="flex items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => 'person'])</span>
                        <h2 id="data-diri-title" class="text-xl font-bold tracking-tight">Data Diri</h2>
                    </div>

                    @if (session('status'))
                        <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status" tabindex="-1" data-profile-saved>{{ session('status') }}</p>
                    @endif

                    <form action="{{ route('jobseeker.profile.update') }}" method="POST" class="mt-5 space-y-5"
                          data-profile-form @if ($errors->hasAny(['name', 'headline', 'residence', 'pronouns', 'residence_details', 'residence_details.*'])) data-profile-unsaved @endif>
                        @csrf
                        @method('PATCH')

                        @include('profile.intro-fields', ['showAccountEmail' => true])

                        @include('profile.save-actions', ['saveLabel' => 'Simpan Data Diri'])
                    </form>
                </section>

                @include('profile.career-sections')
                @include('profile.cv')
                @foreach ($sections as $key => [$title, $fields])
                    @include('profile.detail-section')
                @endforeach
            </div>
        </div>
    </div>
</div>
@endsection
