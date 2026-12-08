@extends('layouts.app')

@section('title', 'Dashboard Perusahaan - MitraKerja')

@section('content')
<div class="container mx-auto px-4 py-8">
    <h1 class="text-2xl font-bold mb-4">Dashboard Perusahaan</h1>
    <p>Selamat datang, {{ auth()->user()->name }}! Anda login sebagai <strong>Perusahaan</strong>.</p>
    <div class="mt-6 flex flex-wrap gap-3">
        <a href="{{ route('employer.vacancies.create') }}" class="inline-flex rounded-xl bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]">Buat Lowongan</a>
        <a href="{{ route('employer.profile.edit') }}" class="inline-flex rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-[#0062E3] hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]">Kelola Profil Perusahaan</a>
    </div>
</div>
@endsection
