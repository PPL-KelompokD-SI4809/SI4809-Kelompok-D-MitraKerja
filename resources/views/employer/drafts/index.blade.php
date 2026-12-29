@extends('layouts.app')
@section('title', 'Draft Lowongan - MitraKerja')
@section('content')
@include('employer.drafts.styles')
<div class="vacancy-ui min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6">
    <div class="mx-auto max-w-5xl">
        <a href="{{ route('dashboard.employer') }}" class="vacancy-back text-sm font-semibold text-blue-700 link-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700">@include('partials.chevron-left') Kembali ke dashboard</a>
        <div class="mt-6 flex flex-wrap items-end justify-between gap-4">
            <div><h1 class="text-3xl font-bold">Draft lowongan</h1><p class="mt-2 text-slate-600">Draft hanya dapat dilihat oleh perusahaan Anda.</p></div>
            <a href="{{ route('employer.drafts.create') }}" class="vacancy-button rounded-lg bg-[#0055DF] px-5 py-3 font-semibold text-white hover:bg-blue-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Buat draft</a>
        </div>
        <div class="mt-6 space-y-4">
            @forelse ($drafts as $draft)
                <article class="vacancy-card flex flex-wrap items-center justify-between gap-4 rounded-2xl border border-blue-100 bg-white p-6">
                    <div><h2 class="text-lg font-semibold">{{ $draft->position ?: 'Lowongan tanpa judul' }}</h2><p class="mt-1 text-sm text-slate-600">{{ $draft->location ?: 'Lokasi belum diisi' }}@if ($draft->workTypeSummary()) · {{ $draft->workTypeSummary() }}@endif · Draft</p></div>
                    <div class="flex items-center gap-4">
                        <a class="vacancy-action font-semibold text-blue-700 link-hover focus-visible:outline focus-visible:outline-2 focus-visible:outline-blue-700" href="{{ route('employer.drafts.edit', $draft->id) }}">Edit draft @include('partials.chevron-right')</a>
                        <form method="POST" action="{{ route('employer.drafts.destroy', $draft->id) }}" data-confirm-title="Hapus draft lowongan?"
                              data-confirm-message="Draft {{ $draft->position ?: 'tanpa judul' }} akan dihapus permanen." data-confirm-label="Hapus Draft">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="cursor-pointer px-2 py-1 font-semibold text-red-700 link-hover link-hover-danger focus-visible:outline focus-visible:outline-2 focus-visible:outline-red-700">Hapus</button>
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
