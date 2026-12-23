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
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Lihat status lowongan perusahaan atau lanjutkan draft yang tersimpan.</p>
                    <div class="mt-5 flex flex-wrap gap-3">
                        <a href="{{ route('kelola-lowongan.index') }}" class="inline-flex rounded-lg bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Lihat daftar lowongan</a>
                        <a href="{{ route('employer.drafts.index') }}" class="inline-flex rounded-lg border border-blue-200 bg-white px-5 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Kelola draft lowongan</a>
                    </div>
                </section>
                <section class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8">
                    <h2 class="text-xl font-bold">Kandidat</h2>
                    <p class="mt-3 text-sm leading-relaxed text-slate-600">Tinjau daftar kandidat yang melamar beserta status seleksinya melalui halaman daftar lowongan perusahaan Anda.</p>
                    <div class="mt-5">
                        <a href="{{ route('kelola-lowongan.index') }}" class="inline-flex rounded-lg border border-blue-200 bg-white px-5 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Lihat kandidat per lowongan</a>
                    </div>
                </section>
            </div>
            <aside class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8">
                @php($companyProfile = auth()->user()->companyProfile)
                <h2 class="text-xl font-bold">Akun perusahaan</h2>
                <dl class="mt-5 space-y-4">
                    <div><dt class="text-sm text-slate-600">Nama akun</dt><dd class="mt-1 break-words font-semibold">{{ auth()->user()->name }}</dd></div>
                    <div><dt class="text-sm text-slate-600">Email</dt><dd class="mt-1 break-all font-medium">{{ auth()->user()->email }}</dd></div>
                    @if ($companyProfile)
                        <div><dt class="text-sm text-slate-600">Nama perusahaan</dt><dd class="mt-1 break-words font-semibold">{{ $companyProfile->company_name }}</dd></div>
                        <div><dt class="text-sm text-slate-600">Bidang usaha</dt><dd class="mt-1 break-words font-medium">{{ $companyProfile->industry }}</dd></div>
                        <div><dt class="text-sm text-slate-600">Alamat perusahaan</dt><dd class="mt-1 break-words text-sm text-slate-700">{{ $companyProfile->address }}</dd></div>
                        @if ($companyProfile->contact_email)
                            <div><dt class="text-sm text-slate-600">Email perusahaan</dt><dd class="mt-1 break-all text-sm text-slate-700">{{ $companyProfile->contact_email }}</dd></div>
                        @endif
                        @if ($companyProfile->phone)
                            <div><dt class="text-sm text-slate-600">Nomor telepon</dt><dd class="mt-1 break-words text-sm text-slate-700">{{ $companyProfile->phone }}</dd></div>
                        @endif
                        @if ($companyProfile->website)
                            <div><dt class="text-sm text-slate-600">Situs web</dt><dd class="mt-1 break-all text-sm text-slate-700">{{ $companyProfile->website }}</dd></div>
                        @endif
                    @else
                        <div><dt class="text-sm text-slate-600">Profil perusahaan</dt><dd class="mt-1 text-sm text-slate-500">Belum dilengkapi.</dd></div>
                    @endif
                </dl>
                <div class="mt-5">
                    <a href="{{ route('employer.profile.edit') }}" class="inline-flex w-full items-center justify-center rounded-lg bg-[#0062E3] px-4 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Kelola profil perusahaan</a>
                </div>
                <p class="mt-6 border-t border-slate-100 pt-5 text-sm leading-relaxed text-slate-600">
                    Pantau status pengajuan dan catatan verifikasi Admin di halaman
                    <a href="{{ route('kelola-lowongan.index') }}" class="font-semibold text-[#0062E3] hover:underline">daftar lowongan</a>.
                </p>
            </aside>
        </div>
    </div>
</div>
@endsection
