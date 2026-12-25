@extends('auth.password-recovery-layout')

@section('title', 'Lupa kata sandi')

@section('content')
    <p class="mt-2 text-sm text-slate-600">Masukkan alamat email akun untuk meminta tautan pemulihan.</p>

    @if (session('status'))
        <p class="mt-4 rounded-xl border border-blue-200 bg-blue-50 p-4 text-sm" role="status">{{ session('status') }}</p>
    @endif
    @error('link')
        <p class="mt-4 text-sm text-red-600" role="alert">{{ $message }}</p>
    @enderror

    <form action="{{ route('password.email') }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <div>
            <label for="email" class="mb-2 block text-sm font-semibold">Alamat email</label>
            <input id="email" name="email" type="email" maxlength="255" value="{{ old('email') }}"
                   autocomplete="email" required @error('email') aria-invalid="true" aria-describedby="email-error" @enderror
                   class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
            @error('email')
                <p id="email-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <button type="submit" class="w-full rounded-xl bg-[#0062E3] px-5 py-3 text-sm font-bold text-white hover:bg-blue-700">Kirim tautan pemulihan</button>
    </form>
    <a href="{{ route('login') }}" class="mt-5 inline-block text-sm font-semibold text-[#0062E3] hover:underline">Kembali ke halaman masuk</a>
@endsection
