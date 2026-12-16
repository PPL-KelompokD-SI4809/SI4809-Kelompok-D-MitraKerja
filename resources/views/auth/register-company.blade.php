<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Daftar Perusahaan - MitraKerja</title>
    <meta name="description" content="Buat akun MitraKerja sebagai perusahaan.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.auth-page-styles')
</head>
<body class="min-h-screen bg-white font-sans text-[#0B1A30] antialiased">
    <main class="grid min-h-screen lg:grid-cols-2">
        @include('partials.register-showcase', ['role' => 'employer'])
        <section class="flex min-w-0 flex-col px-6 py-8 sm:px-10 lg:justify-center lg:px-16" aria-labelledby="register-title">
            <div class="lg:hidden">@include('partials.auth-brand')</div>
            <div class="login-form-entrance mx-auto w-full max-w-[420px] py-10 lg:py-12">
                <div class="mb-7 text-center">
                    <h1 id="register-title" class="text-3xl font-semibold tracking-tight text-[#0B1A30]">Daftar sebagai Perusahaan</h1>
                    <p class="mt-2 text-sm text-slate-600">Isi data akun Anda untuk memulai.</p>
                </div>
                @if (session('status'))
                    <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->has('registration'))
                    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900" role="alert">
                        {{ $errors->first('registration') }}
                    </div>
                @endif

                @if ($errors->has('role'))
                    <div class="mb-5 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm leading-relaxed text-amber-900" role="alert">
                        {{ $errors->first('role') }}
                    </div>
                @endif

                <form method="POST" action="{{ route('employer.register.store') }}" class="space-y-5" novalidate>
                    @csrf
                    <div>
                        <label for="name" class="mb-1.5 block text-sm font-semibold text-slate-700">Nama akun</label>
                        <input id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="nickname" required autofocus aria-describedby="name-error" @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-400 bg-red-50/40 focus:border-red-500 focus:ring-red-100' => $errors->has('name'), 'border-slate-200 bg-white focus:border-[#0062E3] focus:ring-blue-100' => ! $errors->has('name')]) placeholder="Masukkan nama akun perusahaan">
                        @error('name')<p id="name-error" class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="email" class="mb-1.5 block text-sm font-semibold text-slate-700">Alamat email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required aria-describedby="email-error" @class(['w-full rounded-xl border px-4 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-400 bg-red-50/40 focus:border-red-500 focus:ring-red-100' => $errors->has('email'), 'border-slate-200 bg-white focus:border-[#0062E3] focus:ring-blue-100' => ! $errors->has('email')]) placeholder="nama@perusahaan.com">
                        @error('email')<p id="email-error" class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="mb-1.5 block text-sm font-semibold text-slate-700">Kata sandi</label>
                        <div class="relative">
                            <input id="password" name="password" type="password" autocomplete="new-password" required aria-describedby="password-help password-error" @class(['w-full rounded-xl border pl-4 pr-14 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:ring-4', 'border-red-400 bg-red-50/40 focus:border-red-500 focus:ring-red-100' => $errors->has('password'), 'border-slate-200 bg-white focus:border-[#0062E3] focus:ring-blue-100' => ! $errors->has('password')]) placeholder="Minimal 8 karakter">
                            @include('partials.register-password-toggle', ['target' => 'password', 'label' => 'kata sandi'])
                        </div>
                        <p id="password-help" class="mt-1.5 text-xs text-slate-500">Gunakan minimal 8 karakter.</p>
                        @error('password')<p id="password-error" class="mt-1.5 text-xs font-medium text-red-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-slate-700">Konfirmasi kata sandi</label>
                        <div class="relative">
                            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required placeholder="Ketik ulang kata sandi" class="w-full rounded-xl border border-slate-200 bg-white pl-4 pr-14 py-3 text-sm text-slate-900 outline-none transition placeholder:text-slate-400 focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
                            @include('partials.register-password-toggle', ['target' => 'password_confirmation', 'label' => 'konfirmasi kata sandi'])
                        </div>
                    </div>

                    <button type="submit" class="inline-flex w-full items-center justify-center rounded-xl bg-[#0062E3] px-5 py-3.5 text-sm font-bold text-white shadow-sm transition hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-200 active:scale-[0.99]">
                        Buat Akun Perusahaan
                    </button>
                </form>

                <p class="mt-6 text-center text-sm text-slate-600">Sudah punya akun? <a href="{{ route('login', ['role' => 'employer']) }}" class="font-semibold text-[#0062E3] hover:underline">Masuk</a></p>
                <a href="{{ route('home') }}" class="mt-5 flex items-center justify-center gap-2 rounded-lg px-3 py-2 text-sm font-medium text-slate-600 hover:text-[#0062E3] lg:hidden">← Kembali ke beranda</a>
            </div>
        </section>
    </main>


    @include('partials.register-password-script')
</body>
</html>
