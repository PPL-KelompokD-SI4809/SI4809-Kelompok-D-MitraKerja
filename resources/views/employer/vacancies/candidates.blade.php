@extends('layouts.app')

@section('title', 'Daftar Kandidat - MitraKerja')

@section('content')
@php
    $statuses = \App\Enums\ApplicationStatus::cases();
@endphp

<div class="min-h-screen bg-[#E8F0FC] py-8 text-[#0B1A30] sm:py-12">
    <div class="mx-auto max-w-5xl px-4 sm:px-6 lg:px-8">
        <div class="flex flex-wrap items-center gap-x-5 gap-y-2 text-sm font-semibold text-[#0062E3]">
            @if ($vacancy)
                <a href="{{ route('kelola-lowongan.show', $vacancy->id) }}" class="inline-flex items-center gap-2 rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]">
                    <span aria-hidden="true">←</span> Kembali ke detail lowongan
                </a>
            @endif
            <a href="{{ route('kelola-lowongan.index') }}" class="inline-flex items-center gap-2 rounded-sm hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]">
                Daftar lowongan perusahaan
            </a>
        </div>

        <header class="mt-5 flex flex-wrap items-start justify-between gap-4">
            <div class="min-w-0">
                <p class="text-xs font-semibold tracking-wider text-[#0055DF] uppercase">Kandidat Lowongan</p>
                <h1 class="mt-1 text-2xl font-bold tracking-tight break-words sm:text-3xl">
                    {{ $vacancy?->position ?: 'Daftar Kandidat Pelamar' }}
                </h1>
                @if ($vacancy)
                    <p class="mt-1.5 text-sm text-[#40547A]">
                        {{ $vacancy->location ?: 'Lokasi belum diisi' }}
                        @if ($vacancy->workTypeSummary())
                            &middot; {{ $vacancy->workTypeSummary() }}
                        @endif
                    </p>
                @endif
            </div>
            @if ($vacancy)
                @include('employer.vacancies.status', ['status' => $vacancy->status])
            @endif
        </header>

        @if (session('status'))
            <div role="status" class="mt-6 rounded-2xl border border-green-200 bg-green-50 px-5 py-4 text-sm font-medium text-green-900">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div role="alert" class="mt-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-900">
                <p class="font-bold">Gagal memperbarui tahap seleksi</p>
                <ul class="mt-1 list-disc pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($loadError)
            <section role="alert" aria-live="polite" class="mt-6 rounded-2xl border border-red-200 bg-red-50 p-6 text-red-900">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold">Gagal Memuat Daftar Kandidat</h2>
                        <p class="mt-1 text-sm text-red-800">{{ $loadError }}</p>
                    </div>
                    <a href="{{ route('employer.vacancies.applications', $vacancyId) }}"
                       class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl border border-red-300 bg-white px-4 py-2 text-sm font-semibold text-red-800 transition hover:bg-red-100">
                        Muat Ulang
                    </a>
                </div>
            </section>
        @else
            <section class="mt-6 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6" aria-label="Ringkasan status kandidat">
                <div class="rounded-2xl border border-[#D9E5F7] bg-white p-4">
                    <p class="text-xs font-medium text-[#40547A]">Total Kandidat</p>
                    <p class="mt-1 text-2xl font-bold text-[#0B1A30]">{{ $statusCounts['total'] ?? 0 }}</p>
                </div>
                @foreach ($statuses as $status)
                    <div class="rounded-2xl border border-[#D9E5F7] bg-white p-4">
                        <p class="text-xs font-medium text-[#40547A]">{{ $status->label() }}</p>
                        <p class="mt-1 text-2xl font-bold text-[#0B1A30]">{{ $statusCounts[$status->value] ?? 0 }}</p>
                    </div>
                @endforeach
            </section>

            @if ($applications->isEmpty())
                <section class="mt-6 rounded-2xl border border-[#D9E5F7] bg-white p-8 text-center sm:p-10" aria-labelledby="empty-candidates-heading">
                    <div class="mx-auto grid size-14 place-items-center rounded-2xl bg-[#E5EFFF] text-[#0055DF]" aria-hidden="true">
                        <svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2" />
                            <circle cx="9" cy="7" r="4" />
                            <path d="M22 21v-2a4 4 0 0 0-3-3.87" />
                            <path d="M16 3.13a4 4 0 0 1 0 7.75" />
                        </svg>
                    </div>
                    <h2 id="empty-candidates-heading" class="mt-4 text-lg font-bold text-[#0B1A30]">
                        Belum ada kandidat yang melamar
                    </h2>
                    <p class="mx-auto mt-1.5 max-w-md text-sm text-[#40547A]">
                        Pelamar yang mengirimkan lamaran untuk lowongan ini akan tampil di sini beserta ringkasan kualifikasi dan status seleksinya.
                    </p>
                </section>
            @else
                <section class="mt-6 space-y-4" aria-label="Daftar kandidat pelamar">
                    @foreach ($applications as $application)
                        @php
                            $candidate = $application->jobSeeker;
                            $profileDetail = $candidate?->jobSeekerProfileDetail;
                            $statusMeta = $application->statusMeta();
                            $submittedAt = $application->submitted_at
                                ? $application->submitted_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm')
                                : '-';
                            $skills = is_array($profileDetail?->skills) ? $profileDetail->skills : [];
                            $education = is_array($profileDetail?->education) ? $profileDetail->education : [];
                            $experience = is_array($profileDetail?->experience) ? $profileDetail->experience : [];
                        @endphp

                        <article class="rounded-2xl border border-[#D9E5F7] bg-white p-5 transition hover:border-[#B6CCF0] sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
                                <div class="min-w-0 flex-1">
                                    <div class="flex flex-wrap items-center gap-3">
                                        <h2 class="text-lg font-bold text-[#0B1A30] break-words">
                                            {{ $candidate?->name ?? 'Kandidat tidak tersedia' }}
                                        </h2>
                                        <span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $statusMeta['badge_class'] }}">
                                            {{ $statusMeta['label'] }}
                                        </span>
                                    </div>

                                    @if ($candidate?->email)
                                        <p class="mt-1 text-sm text-[#40547A] break-all">{{ $candidate->email }}</p>
                                    @endif

                                    <p class="mt-2 text-xs text-[#40547A]">
                                        Diajukan pada: <strong class="font-semibold text-[#0B1A30]">{{ $submittedAt }}</strong>
                                        @if ($application->status_updated_at)
                                            &middot; Diperbarui: <strong class="font-semibold text-[#0B1A30]">{{ $application->status_updated_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}</strong>
                                        @endif
                                    </p>

                                    @if (is_string($application->candidate_note) && trim($application->candidate_note) !== '')
                                        <div class="mt-3 rounded-xl border border-blue-100 bg-blue-50/70 p-3.5 text-sm text-[#0B1A30]">
                                            <p class="text-xs font-semibold text-[#0055DF]">Catatan untuk Kandidat</p>
                                            <p class="mt-1 leading-relaxed break-words whitespace-pre-wrap">{{ $application->candidate_note }}</p>
                                        </div>
                                    @endif

                                    @if (is_string($application->cover_letter) && trim($application->cover_letter) !== '')
                                        <div class="mt-3 rounded-xl border border-slate-100 bg-slate-50 p-3.5 text-sm text-slate-700">
                                            <p class="text-xs font-semibold text-slate-600">Catatan / Ringkasan Lamaran</p>
                                            <p class="mt-1 leading-relaxed break-words whitespace-pre-wrap">{{ $application->cover_letter }}</p>
                                        </div>
                                    @endif

                                    @if ($skills !== [] || $education !== [] || $experience !== [])
                                        <dl class="mt-4 grid gap-3 border-t border-slate-100 pt-3 text-xs text-[#40547A] sm:grid-cols-3">
                                            @if ($education !== [])
                                                <div>
                                                    <dt class="font-semibold text-[#0B1A30]">Pendidikan</dt>
                                                    <dd class="mt-1 space-y-0.5">
                                                        @foreach (array_slice($education, 0, 2) as $edu)
                                                            <p class="break-words">{{ trim(($edu['school'] ?? '').' — '.($edu['program'] ?? ''), ' —') }}</p>
                                                        @endforeach
                                                    </dd>
                                                </div>
                                            @endif
                                            @if ($experience !== [])
                                                <div>
                                                    <dt class="font-semibold text-[#0B1A30]">Pengalaman Kerja</dt>
                                                    <dd class="mt-1 space-y-0.5">
                                                        @foreach (array_slice($experience, 0, 2) as $exp)
                                                            <p class="break-words">{{ trim(($exp['position'] ?? '').' di '.($exp['company'] ?? ''), ' di') }}</p>
                                                        @endforeach
                                                    </dd>
                                                </div>
                                            @endif
                                            @if ($skills !== [])
                                                <div>
                                                    <dt class="font-semibold text-[#0B1A30]">Keterampilan</dt>
                                                    <dd class="mt-1 break-words">
                                                        {{ collect($skills)->pluck('name')->filter()->take(5)->implode(', ') }}
                                                    </dd>
                                                </div>
                                            @endif
                                        </dl>
                                    @endif
                                </div>

                                <div class="flex shrink-0 items-center sm:self-center">
                                    <a href="{{ route('applications.show', $application->id) }}"
                                       class="inline-flex items-center gap-1 rounded-lg border border-blue-200 bg-white px-4 py-2 text-xs font-semibold text-[#0055DF] transition hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0055DF]">
                                        Ringkasan JSON <span aria-hidden="true">&rarr;</span>
                                    </a>
                                </div>
                            </div>

                            @if ($vacancy)
                                <form method="POST"
                                      action="{{ route('employer.vacancies.applications.update-status', [$vacancy->id, $application->id]) }}"
                                      class="mt-4 flex flex-col gap-3 border-t border-slate-100 pt-4 sm:flex-row sm:items-end">
                                    @csrf
                                    @method('PATCH')

                                    <div class="sm:w-52">
                                        <label for="status-{{ $application->id }}" class="block text-xs font-semibold text-[#0B1A30]">
                                            Tahap Seleksi
                                        </label>
                                        <select id="status-{{ $application->id }}"
                                                name="status"
                                                required
                                                class="mt-1 block w-full rounded-xl border border-[#D9E5F7] bg-white px-3 py-2 text-sm text-[#0B1A30] focus:border-[#0055DF] focus:ring-2 focus:ring-[#0055DF]/20 focus:outline-none">
                                            @foreach ($statuses as $statusOption)
                                                <option value="{{ $statusOption->value }}" @selected($application->status === $statusOption->value)>
                                                    {{ $statusOption->label() }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="min-w-0 flex-1">
                                        <label for="candidate-note-{{ $application->id }}" class="block text-xs font-semibold text-[#0B1A30]">
                                            Catatan untuk Kandidat <span class="font-normal text-[#40547A]">(opsional)</span>
                                        </label>
                                        <input id="candidate-note-{{ $application->id }}"
                                               type="text"
                                               name="candidate_note"
                                               maxlength="1000"
                                               value="{{ $application->candidate_note }}"
                                               placeholder="Contoh: Jadwal wawancara atau catatan tindak lanjut"
                                               class="mt-1 block w-full rounded-xl border border-[#D9E5F7] bg-white px-3 py-2 text-sm text-[#0B1A30] placeholder:text-slate-400 focus:border-[#0055DF] focus:ring-2 focus:ring-[#0055DF]/20 focus:outline-none">
                                    </div>

                                    <button type="submit"
                                            class="inline-flex min-h-10 shrink-0 items-center justify-center rounded-xl bg-[#0055DF] px-4 py-2 text-sm font-semibold text-white transition hover:bg-[#0044B8] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0055DF]">
                                        Simpan Tahap
                                    </button>
                                </form>
                            @endif
                        </article>
                    @endforeach
                </section>
            @endif
        @endif
    </div>
</div>
@endsection
