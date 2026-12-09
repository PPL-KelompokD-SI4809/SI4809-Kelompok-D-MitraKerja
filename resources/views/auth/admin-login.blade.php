@extends('layouts.app')

@section('title', 'Masuk Admin - MitraKerja')

@section('content')
<div class="flex min-h-screen items-center justify-center bg-[#E8F0FC] px-4 py-12 text-[#0B1A30]">
    <section class="w-full max-w-md rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-10">
        <p class="text-sm font-semibold text-[#0055DF]">MitraKerja</p>
        <h1 class="mt-3 text-3xl font-bold tracking-tight">Masuk admin</h1>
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
        <a href="{{ route('home') }}" class="mt-6 inline-block text-sm font-medium text-[#0055DF] hover:underline">Kembali ke beranda</a>
    </section>
</div>
@endsection
