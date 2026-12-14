@extends('layouts.app')
@section('title', 'Draft Lowongan - MitraKerja')
@section('content')
@include('employer.drafts.styles')
<div class="vacancy-ui min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6">
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('dashboard.employer') }}" class="vacancy-back text-sm font-semibold text-blue-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700"><svg class="vacancy-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M19 12H5m0 0 6-6m-6 6 6 6"/></svg>Kembali ke dashboard</a>
        <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
            <div><h1 class="text-3xl font-bold">Draft lowongan</h1><p class="mt-2 text-slate-600">Draft hanya dapat dilihat oleh perusahaan Anda.</p></div>
            <a href="{{ route('employer.drafts.create') }}" class="vacancy-button rounded-lg bg-[#0055DF] px-5 py-3 font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Buat draft</a>
        </div>
        <div class="mt-6 space-y-4">
            @if (session('success'))<p role="status" class="rounded-xl bg-green-50 p-4 text-sm text-green-800">{{ session('success') }}</p>@endif
            @if (session('error'))<p role="alert" class="rounded-xl bg-red-50 p-4 text-sm text-red-800">{{ session('error') }}</p>@endif
            @forelse ($drafts as $draft)
                <article class="vacancy-card flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-blue-100 bg-white p-6">
                    <div><h2 class="text-lg font-semibold">{{ $draft->position ?: 'Lowongan tanpa judul' }}</h2><p class="mt-1 text-sm text-slate-600">{{ $draft->location ?: 'Lokasi belum diisi' }}@if ($draft->workTypeSummary()) · {{ $draft->workTypeSummary() }}@endif · Draft</p></div>
                    <div class="flex items-center gap-4">
                        <a class="vacancy-action font-semibold text-blue-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700" href="{{ route('employer.drafts.edit', $draft->id) }}">Edit draft <svg class="vacancy-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M5 12h14m0 0-6-6m6 6-6 6"/></svg></a>
                        <form method="POST" action="{{ route('employer.drafts.destroy', $draft->id) }}" onsubmit="return confirm('Hapus draft lowongan ini? Draft yang dihapus tidak dapat dipulihkan.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="font-semibold text-red-700 hover:underline focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700">Hapus</button>
                        </form>
                    </div>
                </article>
            @empty
                <div class="rounded-2xl border border-blue-100 bg-white p-8 text-slate-600">Belum ada draft. Buat draft untuk mulai menyiapkan lowongan.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
