@extends('layouts.app')

@section('title', 'Detail Pengajuan Lowongan - MitraKerja')

@section('content')
@php
    $fromSubmissions = request()->query('from') === 'submissions';
    $listUrl = route($fromSubmissions ? 'admin.vacancies.submissions' : 'admin.vacancies.queue', array_filter([
        'page' => $queuePage ?? null,
        ...($filters ?? []),
    ]));
@endphp
<div class="min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6 sm:py-14">
    <div class="mx-auto max-w-5xl">
        <a href="{{ $listUrl }}" class="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-[#0055DF] link-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0055DF]">
            @include('partials.chevron-left') {{ $fromSubmissions ? 'Kembali ke daftar pengajuan' : 'Kembali ke antrean lowongan' }}
        </a>

        @if ($vacancy === null)
            <h1 class="mt-5 mb-6 text-2xl font-bold tracking-tight sm:text-3xl">Detail pengajuan lowongan</h1>
            <div class="rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800" role="alert">
                <p class="font-semibold">Detail pengajuan gagal dimuat.</p>
                <a href="{{ route('admin.vacancies.show', request()->route('id')) }}" class="mt-3 inline-flex rounded-sm font-semibold underline focus-visible:outline-2 focus-visible:outline-offset-4">Coba lagi</a>
            </div>
        @else
            @php($companyProfile = $vacancy->employer?->companyProfile)
            @php($companyName = $companyProfile?->company_name ?: ($vacancy->employer?->name ?: 'Belum diisi'))
            @php($workType = $vacancy->workTypeSummary())
            @php($languagesList = collect($vacancy->languages ?? [])->map(function ($lang, $idx) use ($vacancy) {
                $level = $vacancy->language_levels[$idx] ?? null;
                return $level ? $lang.' ('.$level.')' : $lang;
            })->filter()->values()->all())
            @php($experienceList = collect($vacancy->experience_requirements ?? [])->map(function ($item) {
                if (! is_array($item)) {
                    return null;
                }
                $field = $item['field'] ?? null;
                $months = $item['months'] ?? null;
                if ($field && $months) {
                    return $field.' ('.$months.' bulan)';
                }
                return $field ?: ($months ? $months.' bulan' : null);
            })->filter()->values()->all())
            @if ($experienceList === [] && ($vacancy->experience_field || $vacancy->experience_months))
                @php($experienceList = [trim(($vacancy->experience_field ?? '').($vacancy->experience_months ? ' ('.$vacancy->experience_months.' bulan)' : ''))])
            @endif

            <header class="mt-5 mb-8">
                <p class="text-sm font-semibold text-[#0055DF]">Verifikasi Pengajuan Lowongan</p>
                <div class="mt-2 flex flex-wrap items-center gap-3">
                    <h1 class="min-w-0 text-3xl font-bold tracking-tight break-words sm:text-4xl">{{ $vacancy->position ?: 'Posisi belum diisi' }}</h1>
                    @include('employer.vacancies.status', ['status' => $vacancy->status])
                </div>
                <p class="mt-2 text-sm text-slate-600">
                    {{ $companyName }} &middot; {{ $vacancy->location ?: 'Lokasi belum diisi' }}
                    @if ($workType)
                        &middot; {{ $workType }}
                    @endif
                </p>
            </header>

            @if ($errors->has('decision'))
                <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800">
                    {{ $errors->first('decision') }}
                </div>
            @endif

            <div class="space-y-6">
                <section class="space-y-6 rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8" aria-labelledby="vacancy-info-heading">
                    <h2 id="vacancy-info-heading" class="text-xl font-semibold">Informasi pengajuan</h2>

                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-slate-700">Judul / posisi lowongan</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $vacancy->position ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Lokasi kerja</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $vacancy->location ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Tipe pekerjaan</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $vacancy->employment_type ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Sistem kerja</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $vacancy->work_arrangement ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Pendidikan minimal</dt>
                            <dd class="mt-1 break-words text-slate-600">
                                @if ($vacancy->education_level)
                                    {{ $vacancy->education_level }}
                                    @if ($vacancy->education_field)
                                        ({{ $vacancy->education_field }})
                                    @endif
                                @else
                                    Belum diisi
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Tanggal pengajuan / pembaruan</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $vacancy->updated_at ? $vacancy->updated_at->translatedFormat('d M Y, H:i') : 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Keterampilan wajib</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ is_array($vacancy->required_skills) && $vacancy->required_skills !== [] ? implode(', ', $vacancy->required_skills) : 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Keterampilan tambahan</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ is_array($vacancy->preferred_skills) && $vacancy->preferred_skills !== [] ? implode(', ', $vacancy->preferred_skills) : 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Kemampuan bahasa</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $languagesList !== [] ? implode(', ', $languagesList) : 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Pengalaman kerja</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $experienceList !== [] ? implode(', ', $experienceList) : 'Belum diisi' }}</dd>
                        </div>
                    </dl>

                    @foreach (['description' => 'Deskripsi pekerjaan', 'qualifications' => 'Kualifikasi / persyaratan', 'requirements' => 'Persyaratan lainnya'] as $field => $label)
                        <div>
                            <h3 class="text-sm font-semibold text-slate-700">{{ $label }}</h3>
                            <p class="mt-2 text-sm leading-relaxed break-words whitespace-pre-wrap text-slate-600">{{ is_string($vacancy->{$field}) && trim($vacancy->{$field}) !== '' ? $vacancy->{$field} : 'Belum diisi' }}</p>
                        </div>
                    @endforeach
                </section>

                <section class="space-y-4 rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8" aria-labelledby="company-info-heading">
                    <h2 id="company-info-heading" class="text-xl font-semibold">Informasi perusahaan</h2>
                    <dl class="grid gap-4 text-sm sm:grid-cols-2">
                        <div>
                            <dt class="font-semibold text-slate-700">Nama perusahaan</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $companyName }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Bidang usaha</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $companyProfile?->industry ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Email kontak</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $companyProfile?->contact_email ?: 'Belum diisi' }}</dd>
                        </div>
                        <div>
                            <dt class="font-semibold text-slate-700">Nomor telepon</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $companyProfile?->phone ?: 'Belum diisi' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-slate-700">Alamat perusahaan</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $companyProfile?->address ?: 'Belum diisi' }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="font-semibold text-slate-700">Situs web</dt>
                            <dd class="mt-1 break-words text-slate-600">{{ $companyProfile?->website ?: 'Belum diisi' }}</dd>
                        </div>
                    </dl>
                </section>

                @if ($vacancy->status === \App\Models\JobVacancy::STATUS_PENDING_VERIFICATION)
                    @include('admin.vacancies.verification-actions')
                @else
                    <section class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8" aria-labelledby="decision-summary-heading">
                        <h2 id="decision-summary-heading" class="text-xl font-semibold">Status keputusan</h2>
                        <p class="mt-2 text-sm text-slate-600">Pengajuan ini sudah tidak berada pada status menunggu verifikasi.</p>
                        @if ($vacancy->decision_note)
                            <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50 p-4">
                                <p class="text-xs font-semibold uppercase tracking-wide text-slate-500">Catatan admin</p>
                                <p class="mt-1 text-sm leading-relaxed whitespace-pre-wrap text-slate-700">{{ $vacancy->decision_note }}</p>
                            </div>
                        @endif
                    </section>
                @endif

                @include('partials.verification-history', ['decisions' => $vacancy->verificationDecisions])
            </div>
        @endif
    </div>
</div>
@endsection
