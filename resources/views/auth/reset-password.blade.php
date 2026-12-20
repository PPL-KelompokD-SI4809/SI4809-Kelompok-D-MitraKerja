@extends('auth.password-recovery-layout')

@section('title', 'Atur ulang kata sandi')

@section('content')
    <p class="mt-2 break-words text-sm text-slate-600">Atur kata sandi baru untuk {{ $email }}.</p>

    <form action="{{ route('password.update', ['token' => $token]) }}" method="POST" class="mt-6 space-y-4">
        @csrf
        <input type="hidden" name="email" value="{{ $email }}">
        <div>
            <label for="password" class="mb-2 block text-sm font-semibold">Kata sandi baru</label>
            <input id="password" name="password" type="password" autocomplete="new-password" minlength="8" maxlength="72"
                   required aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror
                   class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
            <p id="password-help" class="mt-2 text-sm text-slate-600">Gunakan minimal 8 karakter.</p>
            @error('password')
                <p id="password-error" class="mt-2 text-sm text-red-600" role="alert">{{ $message }}</p>
            @enderror
        </div>
        <div>
            <label for="password_confirmation" class="mb-2 block text-sm font-semibold">Ulangi kata sandi baru</label>
            <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" maxlength="72" required
                   class="w-full rounded-xl border border-slate-200 px-4 py-3 text-sm focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
        </div>
        <button type="submit" class="w-full rounded-xl bg-[#0062E3] px-5 py-3 text-sm font-bold text-white hover:bg-blue-700">Simpan kata sandi baru</button>
    </form>
    <a href="{{ route('password.request') }}" class="mt-5 inline-block text-sm font-semibold text-[#0062E3] hover:underline">Minta tautan pemulihan baru</a>
@endsection
