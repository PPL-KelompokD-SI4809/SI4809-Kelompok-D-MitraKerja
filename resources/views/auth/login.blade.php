<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk - MitraKerja</title>
    <meta name="description" content="Masuk untuk melanjutkan perjalanan karier Anda bersama MitraKerja.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.auth-page-styles')
</head>
<body class="min-h-screen bg-white font-sans text-[#0B1A30] antialiased">
    <main class="min-h-screen">
        <div class="grid min-h-screen w-full {{ $role !== null ? 'lg:grid-cols-2' : '' }}">
            @if (in_array($role, ['job_seeker', 'employer'], true))
            <section class="jobseeker-showcase relative hidden min-h-screen flex-col overflow-hidden bg-[#E8F0FC] lg:flex" aria-label="MitraKerja">
                <div class="relative z-10 flex flex-col items-start gap-3">
                    @include('partials.auth-brand')
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-lg py-1 text-sm font-medium text-slate-600 transition hover:text-[#0062E3] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>Kembali ke beranda</a>

                </div>
                <div class="jobseeker-showcase-content relative z-10 mx-auto flex w-full max-w-xl flex-1 flex-col justify-center">
                    <div class="jobseeker-example relative mx-auto w-full max-w-md" aria-label="{{ $role === 'employer' ? 'Ilustrasi rekrutmen' : 'Contoh lowongan' }}">
                        <div class="absolute inset-3 -rotate-6 rounded-2xl bg-[#B9D7FF]" aria-hidden="true"></div>
                        <div class="jobseeker-example-card relative -rotate-3 rounded-2xl bg-white shadow-[0_12px_28px_rgba(19,60,122,0.22)]">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-[#E8F0FC] text-[#0055DF]" aria-hidden="true"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18m-11 0v2h4v-2"/></svg></span>
                                <div class="min-w-0 flex-1"><p class="text-lg font-semibold text-[#0B1A30]">{{ $role === 'employer' ? 'Kelola Lowongan' : 'Staff Administrasi' }}</p><span class="mt-2 block h-2.5 w-36 max-w-full rounded-full bg-[#D7E6FA]" aria-hidden="true"></span></div>
                                <svg class="size-6 shrink-0 self-start text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4Z"/></svg>
                            </div>
                        </div>
                        <div class="jobseeker-example-card relative rotate-2 rounded-2xl bg-white shadow-[0_12px_28px_rgba(19,60,122,0.22)]">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-[#E8F0FC] text-[#0055DF]" aria-hidden="true"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="12" rx="1"/><path d="m2 20 2-4h16l2 4H2Z"/></svg></span>
                                <div class="min-w-0 flex-1"><p class="text-lg font-semibold text-[#0B1A30]">{{ $role === 'employer' ? 'Temukan Kandidat' : 'IT Support' }}</p><span class="mt-2 block h-2.5 w-28 max-w-full rounded-full bg-[#D7E6FA]" aria-hidden="true"></span></div>
                                <svg class="size-6 shrink-0 self-start text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4Z"/></svg>
                            </div>
                        </div>
                        <div class="jobseeker-example-card relative -rotate-2 rounded-2xl bg-white shadow-[0_12px_28px_rgba(19,60,122,0.22)]">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-[#E8F0FC] text-[#0055DF]" aria-hidden="true"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a2 2 0 0 0 2 2h3l3 5h2l-2-5 7 3V6L8 9H5a2 2 0 0 0-2 2ZM21 9v6"/></svg></span>
                                <div class="min-w-0 flex-1"><p class="text-lg font-semibold text-[#0B1A30]">{{ $role === 'employer' ? 'Pantau Lamaran' : 'Marketing Officer' }}</p><span class="mt-2 block h-2.5 w-32 max-w-full rounded-full bg-[#D7E6FA]" aria-hidden="true"></span></div>
                                <svg class="size-6 shrink-0 self-start text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4Z"/></svg>
                            </div>
                        </div>
                    </div>
                    <p class="jobseeker-showcase-title max-w-xl font-bold tracking-tight text-[#0B1A30]">@if ($role === 'employer') Temukan Talenta<br>untuk Perusahaan Anda @else Langkah Baru<br>Menuju Karier Impian @endif</p>
                    <p class="mt-3 max-w-lg text-base leading-relaxed text-slate-600">{{ $role === 'employer' ? 'Kelola lowongan dan temukan kandidat yang tepat untuk kebutuhan perusahaan Anda.' : 'Temukan peluang kerja yang sesuai dengan keahlian dan minat Anda.' }}</p>
                </div>
                <img class="jobseeker-buildings pointer-events-none absolute inset-x-0 bottom-0 w-full" src="{{ asset('images/login-buildings.png') }}" alt="" aria-hidden="true">
            </section>
            @elseif ($role !== null)
            <section class="relative hidden overflow-hidden lg:flex lg:flex-col lg:justify-between lg:p-12 xl:p-16" aria-label="MitraKerja">
                <img src="{{ asset('images/login-abstract.png') }}" alt="" class="absolute inset-0 h-full w-full object-cover">
                <div class="relative z-10">@include('partials.auth-brand')</div>
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-64 bg-gradient-to-t from-white/95 to-transparent"></div>
                <div class="relative z-10 pb-7">
                    <p class="max-w-md text-3xl font-semibold leading-tight tracking-tight">{{ $role === 'employer' ? 'Temukan kandidat untuk perusahaan Anda.' : 'Langkah baru menuju karier impian.' }}</p>
                    <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-600">{{ $role === 'employer' ? 'Masuk untuk mengelola kebutuhan rekrutmen Anda bersama MitraKerja.' : 'Masuk untuk melanjutkan perjalanan karier Anda bersama MitraKerja.' }}</p>
                </div>
            </section>
            @endif
            <section class="flex min-w-0 flex-col px-6 py-8 sm:px-10 {{ $role !== null ? 'lg:justify-center lg:py-12' : 'lg:py-8' }} lg:px-16" style="position: relative; {{ $role === null ? 'background: #e8f0fc url('.asset('images/login-role-abstract.png').') center / cover no-repeat;' : '' }}" aria-labelledby="login-title">
                <div class="relative {{ $role !== null ? 'lg:hidden' : '' }}">@include('partials.auth-brand')</div>
                <div class="relative mx-auto flex w-full {{ $role !== null ? 'login-form-entrance max-w-[420px] lg:flex-none' : 'max-w-3xl' }} flex-1 flex-col justify-center py-12 lg:py-0">
                    @if ($role === null)<div class="flex flex-col rounded-2xl bg-white p-6 shadow-[0_20px_60px_rgba(16,54,114,0.14)] sm:p-10">
                        <a href="{{ route('home') }}" class="mb-6 inline-flex items-center gap-2 self-start rounded-lg py-1 text-sm font-medium text-slate-600 transition hover:text-[#0062E3] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>Kembali ke beranda</a>
                    @endif
                    <h1 id="login-title" class="text-center text-2xl font-semibold tracking-tight {{ $role !== null ? 'jobseeker-login-title' : 'sm:text-3xl' }}">@if ($role !== null) Masuk sebagai<br class="hidden lg:block"> {{ $role === 'employer' ? 'Pemberi Kerja' : 'Pencari Kerja' }} @else Masuk sebagai siapa? @endif</h1>
                    @if (session('password_reset_status'))
                        <p class="mt-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm text-[#0B1A30]" role="status">{{ session('password_reset_status') }}</p>
                    @endif
                    @if ($role === null)
                        <p class="mt-3 text-center text-base text-slate-600">Pilih jenis akun untuk melanjutkan ke MitraKerja.</p>
                        <div class="mt-10 grid gap-4 sm:grid-cols-2 sm:gap-6">
                            @foreach ($roles as $value => $label)
                              <div class="login-role-entrance">
                                <a href="{{ route('login', ['role' => $value]) }}" class="role-choice group flex h-full min-h-[280px] flex-col items-start rounded-2xl border border-[#D9E5F7] bg-white p-7 hover:border-[#A8C8F5] hover:bg-[#F4F8FF] hover:shadow-[0_10px_24px_rgba(0,85,223,0.08)] motion-safe:hover:-translate-y-0.5 active:scale-[0.99] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]">
                                    <span class="role-choice-icon grid size-16 shrink-0 place-items-center rounded-xl bg-[#DFECFF] text-[#0055DF]" aria-hidden="true">
                                        @if ($value === 'job_seeker')
                                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><circle cx="10" cy="7" r="3.5"/><path d="M3.5 20v-1.5a6.5 6.5 0 0 1 11.6-4M17 15v6m-3-3h6"/></svg>
                                        @else
                                            <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M4 21V5a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v16M2 21h20M17 10h2a1 1 0 0 1 1 1v10M8 7h1m3 0h1M8 11h1m3 0h1M8 15h1m3 0h1M9 21v-3h3v3"/></svg>
                                        @endif
                                    </span>
                                    <span class="mt-5 block min-w-0 flex-1">
                                        <span class="block text-xl font-semibold text-[#0B1A30]">{{ $label }}</span>
                                        <span class="mt-2 block text-sm leading-relaxed text-slate-600">{{ $value === 'job_seeker' ? 'Temukan lowongan yang sesuai dengan keahlian Anda dan lengkapi profil untuk memulai perjalanan karier.' : 'Kelola lowongan perusahaan dan temukan kandidat yang sesuai untuk kebutuhan rekrutmen Anda.' }}</span>
                                    </span>
                                    <span class="mt-6 inline-flex items-center gap-2 self-end rounded-lg bg-[#E8F0FC] px-4 py-2 text-sm font-semibold text-[#0062E3] transition-colors group-hover:bg-[#D9E9FF]">Lanjutkan <svg class="h-4 w-4 transition-transform duration-200 motion-safe:group-hover:translate-x-1" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 18 6-6-6-6"/></svg></span>
                                </a>
                              </div>
                            @endforeach
                        </div>
                        <a href="{{ route('password.request') }}" class="mt-5 self-center rounded-lg px-3 py-1 text-sm font-medium text-[#0062E3] hover:underline">Lupa kata sandi?</a>
                    @else
                        <p class="mt-2 text-center text-sm text-slate-600">
                            Selamat datang di MitraKerja.
                        </p>
                        <form method="POST" action="{{ route('login.store') }}" class="mt-7 space-y-4" novalidate>
                            @csrf
                            <input type="hidden" name="role" value="{{ $role }}">
                            @error('role')<p class="text-sm text-red-600" role="alert">Pilih jenis akun untuk masuk.</p>@enderror
                            <div>
                                <label for="email" class="mb-2 block text-sm font-semibold text-slate-700">Alamat email</label>
                                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if($errors->has('email')) aria-describedby="email-error" @endif placeholder="nama@email.com" class="w-full rounded-xl border border-slate-200 px-4 py-3.5 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
                                @error('email')<p id="email-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                            </div>
                            <div>
                                <label for="password" class="mb-2 block text-sm font-semibold text-slate-700">Kata sandi</label>
                                <div class="relative">
                                    <input id="password" name="password" type="password" autocomplete="current-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if($errors->has('password')) aria-describedby="password-error" @endif placeholder="Masukkan kata sandi Anda" class="w-full rounded-xl border border-slate-200 py-3.5 pl-4 pr-14 text-sm outline-none transition placeholder:text-slate-400 focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
                                    <button id="toggle-password" type="button" aria-controls="password" aria-pressed="false" aria-label="Tampilkan kata sandi" title="Tampilkan kata sandi" class="absolute inset-y-1 right-1 grid aspect-square cursor-pointer place-items-center rounded-lg text-slate-600 transition hover:bg-slate-100 hover:text-[#0062E3] focus-visible:outline-2 focus-visible:outline-blue-600">
                                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                            <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                            <path id="password-eye-slash" d="m3 3 18 18" hidden/>
                                        </svg>
                                    </button>
                                </div>
                                @error('password')<p id="password-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
                                <div class="mt-2 text-right">
                                    <a href="{{ route('password.request') }}" class="text-sm font-medium text-[#0062E3] hover:underline">Lupa kata sandi?</a>
                                </div>
                            </div>
                            <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-[#0062E3] px-5 py-3.5 text-sm font-bold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Masuk</button>
                        </form>
                        <a href="{{ route('login') }}" class="mt-5 self-center rounded-lg px-3 py-1 text-sm font-medium text-[#0062E3] hover:underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]">Ganti jenis akun</a>
                    @endif
                    @if ($role === 'employer')
                        <p class="mt-6 border-t border-slate-200 pt-6 text-center text-xs leading-relaxed text-slate-500 sm:text-sm">Belum punya akun? <a href="{{ route('employer.register') }}" class="font-semibold text-[#0062E3] hover:underline">Daftar sebagai pemberi kerja</a></p>
                    @elseif ($role === 'job_seeker')
                        <p class="mt-6 text-center text-xs leading-relaxed text-slate-500 {{ $role === 'job_seeker' ? 'border-t border-slate-200 pt-6 sm:text-sm' : '' }}">Belum punya akun? <a href="{{ route('jobseeker.register') }}" class="font-semibold text-[#0062E3] hover:underline">{{ $role === 'job_seeker' ? 'Daftar sekarang' : 'Daftar sebagai pencari kerja' }}</a></p>
                    @endif
                    @if ($role !== null)<a href="{{ route('home') }}" class="mt-5 inline-flex items-center gap-2 self-center rounded-lg px-3 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-[#0062E3] lg:hidden">
                        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>
                        Kembali ke beranda
                    </a>@endif
                    @if ($role === null)</div>@endif
                </div>
            </section>
        </div>
    </main>
    <script>
        document.querySelectorAll('.role-choice').forEach((card) => {
            card.addEventListener('click', (event) => {
                if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
                event.preventDefault();
                if (card.classList.contains('is-leaving')) return;
                card.classList.add('is-leaving');
                window.setTimeout(() => { window.location.href = card.href; }, 320);
            });
        });
        document.getElementById('toggle-password')?.addEventListener('click', function () {
            const password = document.getElementById('password');
            const show = password.type === 'password';
            password.type = show ? 'text' : 'password';
            document.getElementById('password-eye-slash').toggleAttribute('hidden', !show);
            this.setAttribute('aria-pressed', String(show));
            this.setAttribute('aria-label', show ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi');
            this.setAttribute('title', this.getAttribute('aria-label'));
        });
    </script>
</body>
</html>
