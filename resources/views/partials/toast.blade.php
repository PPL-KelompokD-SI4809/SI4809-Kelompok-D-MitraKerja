@php
    $notices = collect([
        'status', 'success', 'vacancy_submission_status', 'profile_photo_status', 'profile_banner_status',
        'profile_contact_status', 'password_reset_status',
    ])->map(fn ($key) => session($key))->merge((array) session('profile_detail_status', []))
        ->filter(fn ($message) => is_string($message) && filled($message))->unique();
@endphp

<div id="site-toasts" class="pointer-events-none fixed top-[88px] right-4 z-[60] grid w-[min(24rem,calc(100%-2rem))] max-h-[calc(100dvh-7rem)] auto-rows-max gap-2 sm:right-6" aria-label="Pemberitahuan tindakan">
    @foreach ($notices as $message)
        @include('partials.toast-card', ['toastMessage' => $message, 'toastError' => false])
    @endforeach
    @if (is_string(session('error')) && filled(session('error')))
        @include('partials.toast-card', ['toastMessage' => session('error'), 'toastError' => true])
    @endif
</div>
<template id="site-toast-success">
    @include('partials.toast-card', ['toastMessage' => '', 'toastError' => false])
</template>
<template id="site-toast-error">
    @include('partials.toast-card', ['toastMessage' => '', 'toastError' => true])
</template>
