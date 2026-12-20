<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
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
            <p class="max-w-md text-3xl font-semibold leading-tight tracking-tight">Kelola lowongan bersama MitraKerja.</p>
            <p class="mt-3 max-w-sm text-sm leading-relaxed text-slate-600">Masuk untuk mengakses dashboard admin.</p>
        </div>
    </section>
    <section class="flex min-w-0 flex-col px-6 py-8 sm:px-10 lg:justify-center lg:px-16 lg:py-12" aria-labelledby="admin-login-title">
      <div class="lg:hidden">@include('partials.auth-brand')</div>
      <div class="mx-auto flex w-full max-w-[400px] flex-1 flex-col justify-center py-12 lg:flex-none lg:py-0">
        <h1 id="admin-login-title" class="text-3xl font-bold tracking-tight">Masuk admin</h1>
        <p class="mt-3 text-sm leading-relaxed text-slate-600">Gunakan akun admin yang telah disediakan untuk mengakses antrean lowongan.</p>
        <form method="POST" action="{{ route('admin.login.store') }}" class="mt-8 space-y-5" novalidate>
            @csrf
            <div>
                <label for="email" class="mb-2 block text-sm font-semibold">Alamat email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required aria-invalid="{{ $errors->has('email') ? 'true' : 'false' }}" @if($errors->has('email')) aria-describedby="email-error" @endif class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-600 focus:outline-none focus:ring-4 focus:ring-blue-100">
                @error('email')<p id="email-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <div>
                <label for="password" class="mb-2 block text-sm font-semibold">Kata sandi</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required aria-invalid="{{ $errors->has('password') ? 'true' : 'false' }}" @if($errors->has('password')) aria-describedby="password-error" @endif class="w-full rounded-xl border border-slate-300 px-4 py-3 focus:border-blue-600 focus:outline-none focus:ring-4 focus:ring-blue-100">
                @error('password')<p id="password-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="w-full rounded-xl bg-[#0055DF] px-5 py-3 font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Masuk</button>
        </form>
        <a href="{{ route('home') }}" class="mt-6 inline-flex items-center gap-2 self-start rounded-lg px-2 py-2 text-sm font-medium text-slate-600 transition hover:bg-slate-100 hover:text-[#0055DF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>Kembali ke beranda</a>
      </div>
    </section>
</main>
</body>
</html>
