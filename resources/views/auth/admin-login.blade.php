<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('partials.favicon')
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Admin - MitraKerja</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-white font-sans text-[#0B1A30] antialiased">
<main class="grid min-h-screen lg:grid-cols-2">
    <section class="relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16" aria-label="MitraKerja">
        <img src="{{ asset('images/login-abstract.png') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
        <div class="relative z-10">@include('partials.auth-brand')</div>
        <div class="pointer-events-none absolute inset-x-0 bottom-0 h-64 bg-gradient-to-t from-white/95 to-transparent"></div>
        <div class="relative z-10 pb-7">
            <p class="max-w-md text-3xl leading-tight font-bold tracking-tight xl:text-4xl">Kelola pengajuan lowongan</p>
            <p class="mt-3 max-w-sm text-base leading-relaxed text-slate-700">Tinjau pengajuan dan verifikasi lowongan sebelum ditayangkan di MitraKerja.</p>
        </div>
    </section>
    <section class="flex min-w-0 flex-col justify-center bg-[#F4F8FD] px-6 py-8 sm:px-10 lg:px-16 lg:py-12" aria-labelledby="admin-login-title">
        <div class="mx-auto w-full max-w-[460px]">
            <div class="mb-8 lg:hidden">@include('partials.auth-brand')</div>
            <a href="{{ route('home') }}" class="mb-4 inline-flex min-h-10 items-center gap-2 rounded-lg px-2 text-sm font-semibold text-slate-600 link-hover focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">
                @include('partials.chevron-left')
                Kembali ke beranda
            </a>
            <div class="rounded-2xl border border-[#D9E5F7] bg-white p-6 shadow-sm sm:p-10">
                <span class="mb-5 grid size-12 place-items-center rounded-xl bg-[#E8F0FC] text-[#0059D4]" aria-hidden="true">
                    <svg class="size-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s7-3.5 7-10V5l-7-3-7 3v7c0 6.5 7 10 7 10Z"/><path d="m9 12 2 2 4-4"/></svg>
                </span>
                <h1 id="admin-login-title" class="text-3xl font-bold tracking-tight sm:text-4xl">Masuk admin</h1>
                @php
                    $submitClass = 'min-h-13 w-full cursor-pointer rounded-xl bg-[#0059D4] px-5 py-3 text-base font-bold text-white transition-colors hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700';
                @endphp
                @auth
                    @php
                        $currentAccount = match (true) {
                            auth()->user()->isEmployer() => 'akun Pemberi Kerja',
                            auth()->user()->isJobSeeker() => 'akun Pencari Kerja',
                            default => 'akun lain',
                        };
                    @endphp
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Anda masih masuk dengan {{ $currentAccount }}. Keluar dari akun ini untuk melanjutkan ke formulir login admin.</p>
                    <form method="POST" action="{{ route('logout') }}" class="mt-7" data-confirm-title="Ganti ke akun Admin?"
                          data-confirm-message="Sesi akun saat ini akan berakhir, lalu formulir masuk Admin akan terbuka."
                          data-confirm-label="Keluar dan lanjutkan" data-confirm-danger="false">
                        @csrf
                        <input type="hidden" name="return_to" value="admin-login">
                        <button type="submit" class="{{ $submitClass }}">Keluar dan masuk sebagai admin</button>
                    </form>
                @else
                    <p class="mt-2 text-sm leading-relaxed text-slate-600">Gunakan akun admin untuk membuka dashboard MitraKerja.</p>

                    @php($inputClass = 'min-h-13 w-full rounded-xl border border-[#D9E5F7] bg-white px-4 py-3 text-base outline-none transition placeholder:text-slate-500 focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100 aria-[invalid=true]:border-red-600')
                    <form method="POST" action="{{ route('admin.login.store') }}" class="mt-7 space-y-5" novalidate>
                        @csrf
                        <div>
                            <label for="email" class="mb-2 block text-sm font-semibold">Alamat email</label>
                            <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required placeholder="nama@email.com"
                                   aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}"
                                   @error('email') aria-describedby="email-error" @enderror
                                   class="{{ $inputClass }}">
                            @error('email')
                                <p id="email-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <div>
                            <label for="password" class="mb-2 block text-sm font-semibold">Kata sandi</label>
                            <div class="relative">
                                <input id="password" name="password" type="password" autocomplete="current-password" required placeholder="Masukkan kata sandi"
                                       aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}"
                                       @error('password') aria-describedby="password-error" @enderror
                                       class="{{ $inputClass }} pr-14">
                                @include('partials.register-password-toggle', ['target' => 'password', 'label' => 'kata sandi'])
                            </div>
                            @error('password')
                                <p id="password-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                            @enderror
                        </div>
                        <button type="submit" class="{{ $submitClass }}">Masuk</button>
                    </form>
                @endauth
            </div>
        </div>
    </section>
</main>
@include('partials.action-confirmation')
@include('partials.toast')
@guest
    @include('partials.register-password-script')
@endguest
</body>
</html>
