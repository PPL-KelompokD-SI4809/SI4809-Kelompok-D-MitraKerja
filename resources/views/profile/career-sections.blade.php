@php
    $about = $details?->about;
    $aboutValue = old('about', $about);
    $preferences = $details?->job_preferences ?? [];
@endphp

@component('profile.career-editor', ['section' => 'about', 'title' => 'Tentang Saya', 'icon' => 'about', 'routeName' => 'jobseeker.profile.about', 'careerAvailable' => $careerAvailable])
    @slot('preview')
        @if (filled($about))
            <span class="block text-sm leading-relaxed break-words whitespace-pre-wrap text-slate-700">{{ $about }}</span>
        @else
            <span class="block rounded-xl border border-dashed border-blue-100 bg-[#F8FBFF] px-4 py-3.5 text-sm text-slate-600">Ceritakan latar belakang, keterampilan utama, atau bidang yang Anda minati.</span>
        @endif
    @endslot
    @include('profile.about-input', ['errorBag' => 'about'])
@endcomponent

@component('profile.career-editor', ['section' => 'preferences', 'title' => 'Preferensi Kerja', 'icon' => 'experience', 'routeName' => 'jobseeker.profile.preferences', 'careerAvailable' => $careerAvailable])
    @slot('preview')
        @if ($preferences !== [])
            @include('profile.preference-summary')
        @else
            <span class="block rounded-xl border border-dashed border-blue-100 bg-[#F8FBFF] px-4 py-3.5 text-sm text-slate-600">Tambahkan posisi yang diminati, kota tujuan, dan pilihan cara bekerja.</span>
        @endif
    @endslot

    @include('profile.preference-fields')
@endcomponent
