@extends('layouts.app')

@section('title', 'Dashboard Perusahaan - MitraKerja')

@section('content')
<div class="min-h-screen bg-[#E8F0FC] py-8 text-[#0B1A30] sm:py-12">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <section class="rounded-2xl bg-[#0055DF] px-6 py-9 text-white sm:px-10 sm:py-12">
            <p class="text-sm font-semibold text-blue-100">Dashboard pemberi kerja</p>
            <h1 class="mt-3 break-words text-3xl font-bold tracking-tight sm:text-4xl">Selamat datang, {{ auth()->user()->name }}</h1>
            <p class="mt-3 max-w-xl text-base leading-relaxed text-blue-50">Kelola kebutuhan rekrutmen perusahaan Anda bersama MitraKerja.</p>
        </section>
        <div class="mt-6 grid gap-5 lg:grid-cols-[minmax(0,2fr)_minmax(0,1fr)]">
            <div class="space-y-5">
                <section class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8">
                    <h2 class="text-xl font-bold">Lowongan perusahaan</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Simpan dan lanjutkan draft lowongan perusahaan Anda.</p>
                    <a href="{{ route('employer.drafts.index') }}" class="mt-5 inline-flex rounded-lg bg-[#0055DF] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Kelola draft lowongan</a>
                </section>
                <section class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8">
                    <h2 class="text-xl font-bold">Kandidat</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Daftar kandidat dan status lamaran sedang dipersiapkan.</p>
                </section>
            </div>
            <aside class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8">
                <h2 class="text-xl font-bold">Akun perusahaan</h2>
                <dl class="mt-5 space-y-4">
                    <div><dt class="text-sm text-slate-600">Nama akun</dt><dd class="mt-1 break-words font-semibold">{{ auth()->user()->name }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Email</dt><dd class="mt-1 break-all font-medium">{{ auth()->user()->email }}</dd></div>
                </dl>
                <p class="mt-6 border-t border-slate-100 pt-5 text-sm leading-relaxed text-slate-600">Status dan catatan verifikasi lowongan akan tersedia di sini.</p>
            </aside>
        </div>
    </div>
</div>
@endsection
