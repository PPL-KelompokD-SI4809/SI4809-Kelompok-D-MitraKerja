@extends('layouts.app')

@section('title', $title.' - MitraKerja')

@section('content')
    <section class="mx-auto max-w-4xl px-4 py-12 sm:px-6">
        <div class="rounded-2xl border border-slate-200 bg-white p-8">
            <h1 class="text-3xl font-bold text-[#0B1A30]">{{ $title }}</h1>
            <p class="mt-3 text-slate-600">{{ $description }}</p>
            <a href="{{ route('dashboard.job_seeker') }}" class="mt-6 inline-flex font-semibold text-[#0062E3] hover:underline">Kembali ke profil</a>
        </div>
    </section>
@endsection
