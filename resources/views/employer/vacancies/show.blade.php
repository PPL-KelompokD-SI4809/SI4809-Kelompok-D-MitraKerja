@extends('layouts.app')

@section('title', 'Detail Lowongan - MitraKerja')

@section('content')
<div class="min-h-screen bg-slate-50 py-8 text-[#0B1A30] sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6">
        <a href="{{ route('kelola-lowongan.index') }}" class="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-blue-700 link-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-blue-700">
            @include('partials.chevron-left') Kembali ke daftar lowongan
        </a>

        @if ($vacancy === null)
            <h1 class="mt-5 mb-6 text-2xl font-bold tracking-tight sm:text-3xl">Detail lowongan</h1>
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800" role="alert">
                <p>Detail lowongan gagal dimuat.</p>
                <a href="{{ route('kelola-lowongan.show', request()->route('id')) }}" class="mt-2 inline-flex rounded-sm font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
            </div>
        @else
            <header class="mt-5 mb-6 flex flex-wrap items-start justify-between gap-4">
                <div class="min-w-0">
                    <div class="flex flex-wrap items-center gap-3">
                        <h1 class="min-w-0 text-2xl font-bold tracking-tight break-words sm:text-3xl">{{ $vacancy->position ?: 'Lowongan tanpa judul' }}</h1>
                        @include('employer.vacancies.status', ['status' => $vacancy->status])
                    </div>
                    <p class="mt-2 text-sm break-words text-slate-600">{{ $vacancy->location ?: 'Lokasi belum diisi' }}</p>
                </div>
                <div class="flex flex-wrap items-center gap-3">
                    @if ($vacancy->isPublished())
                        <a href="{{ route('employer.vacancies.applications', $vacancy->id) }}" class="inline-flex rounded-lg border border-blue-200 bg-white px-5 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Lihat kandidat</a>
                    @endif
                    @if ($vacancy->status === \App\Models\JobVacancy::STATUS_DRAFT)
                        <a href="{{ route('employer.drafts.edit', $vacancy->id) }}" class="inline-flex rounded-lg border border-blue-200 bg-white px-5 py-3 text-sm font-semibold text-blue-700 hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Lanjutkan draft</a>
                        <form method="POST" action="{{ route('kelola-lowongan.submit', $vacancy->id) }}">
                            @csrf
                            <button type="submit" aria-describedby="vacancy-submission-hint" class="inline-flex cursor-pointer rounded-lg bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Ajukan untuk verifikasi</button>
                        </form>
                    @elseif ($vacancy->status === \App\Models\JobVacancy::STATUS_NEEDS_REVISION)
                        <a href="{{ route('employer.drafts.edit', $vacancy->id) }}" class="inline-flex rounded-lg bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Perbaiki pengajuan</a>
                    @endif
                </div>
            </header>

            @if ($vacancy->status === \App\Models\JobVacancy::STATUS_DRAFT)
                <p id="vacancy-submission-hint" class="mb-6 text-sm text-slate-600">Setelah diajukan, lowongan masuk antrean Admin dan draft tidak dapat diedit.</p>
            @endif

            @if ($vacancy->status === \App\Models\JobVacancy::STATUS_NEEDS_REVISION)
                <section id="catatan-pengajuan" class="mb-6 scroll-mt-24 rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-950 sm:p-6" role="status" aria-labelledby="revision-feedback-heading">
                    <h2 id="revision-feedback-heading" class="text-base font-bold text-amber-900">Pengajuan perlu perbaikan</h2>
                    @if ($vacancy->decision_note)
                        <p class="mt-2 font-semibold text-amber-900">Catatan dari admin:</p>
                        <p class="mt-1 leading-relaxed break-words whitespace-pre-wrap text-amber-950">{{ $vacancy->decision_note }}</p>
                    @endif
                    <p class="mt-3 text-xs leading-relaxed text-amber-900">
                        Tindak lanjut: Silakan perbaiki isi pengajuan sesuai catatan admin di atas melalui tombol <strong>Perbaiki pengajuan</strong>, lalu ajukan ulang untuk verifikasi. Lowongan ini tidak tampil sebagai lowongan aktif sebelum disetujui.
                    </p>
                </section>
            @elseif ($vacancy->status === \App\Models\JobVacancy::STATUS_REJECTED)
                <section class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-950 sm:p-6" role="status" aria-labelledby="rejected-feedback-heading">
                    <h2 id="rejected-feedback-heading" class="text-base font-bold text-red-900">Pengajuan lowongan ditolak</h2>
                    @if ($vacancy->decision_note)
                        <p class="mt-2 font-semibold text-red-900">Alasan penolakan dari admin:</p>
                        <p class="mt-1 leading-relaxed break-words whitespace-pre-wrap text-red-950">{{ $vacancy->decision_note }}</p>
                    @endif
                    <p class="mt-3 text-xs leading-relaxed text-red-900">
                        Pengajuan ini tidak tampil sebagai lowongan aktif. Jika ingin mengajukan lowongan baru, perhatikan alasan penolakan di atas.
                    </p>
                    <a href="{{ route('employer.drafts.create') }}" class="mt-4 inline-flex min-h-10 items-center rounded-xl bg-[#0059D4] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-700">Buat lowongan baru</a>
                </section>
            @else
                @php($statusMeta = \App\Models\JobVacancy::statusMeta($vacancy->status))
                <section class="mb-6 rounded-2xl border p-5 text-sm sm:p-6 {{ $statusMeta['panel_class'] }}" role="status" aria-labelledby="status-feedback-heading">
                    <h2 id="status-feedback-heading" class="text-base font-bold">Status pengajuan: {{ $statusMeta['label'] }}</h2>
                    @if ($note = $vacancy->decisionNote())
                        <p class="mt-2 font-semibold">Catatan dari admin:</p>
                        <p class="mt-1 leading-relaxed break-words whitespace-pre-wrap">{{ $note }}</p>
                    @endif
                    <p class="mt-3 text-xs leading-relaxed">{{ $statusMeta['guidance'] }}</p>
                </section>
            @endif

            <section class="space-y-6 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="vacancy-details">
                <h2 id="vacancy-details" class="text-xl font-semibold">Informasi pekerjaan</h2>
                <dl class="grid gap-4 text-sm sm:grid-cols-2">
                    <div>
                        <dt class="font-semibold">Tipe pekerjaan</dt>
                        <dd class="mt-1 break-words text-slate-600">{{ $vacancy->employment_type ?: 'Belum diisi' }}</dd>
                    </div>
                    <div>
                        <dt class="font-semibold">Sistem kerja</dt>
                        <dd class="mt-1 break-words text-slate-600">{{ $vacancy->work_arrangement ?: 'Belum diisi' }}</dd>
                    </div>
                </dl>

                @foreach (['description' => 'Deskripsi pekerjaan', 'requirements' => 'Persyaratan lainnya', 'qualifications' => 'Kualifikasi lainnya'] as $field => $label)
                    @if ($vacancy->{$field})
                        <div>
                            <h3 class="font-semibold">{{ $label }}</h3>
                            <p class="mt-2 text-sm leading-relaxed break-words whitespace-pre-wrap text-slate-600">{{ $vacancy->{$field} }}</p>
                        </div>
                    @endif
                @endforeach
            </section>

            <div class="mt-6">
                @include('partials.verification-history', ['decisions' => $vacancy->verificationDecisions])
            </div>
        @endif
    </div>
</div>
@endsection
