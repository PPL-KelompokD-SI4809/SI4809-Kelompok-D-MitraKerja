@extends('layouts.app')

@section('title', 'Detail Pengajuan Lowongan - MitraKerja')

@section('content')
@php($queueUrl = route('admin.vacancies.queue', array_filter(['page' => $queuePage ?? null])))
<div class="min-h-screen bg-[#E8F0FC] px-4 py-10 text-[#0B1A30] sm:px-6 sm:py-14">
    <div class="mx-auto max-w-5xl">
        <a href="{{ $queueUrl }}" class="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-[#0055DF] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0055DF]">
            <span aria-hidden="true">&larr;</span> Kembali ke antrean lowongan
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

            @if ($errors->any())
                <div role="alert" class="mb-6 rounded-2xl border border-red-200 bg-red-50 p-5 text-sm text-red-800">
                    <p class="font-semibold">Keputusan gagal disimpan:</p>
                    <ul class="mt-2 list-inside list-disc space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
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
                    <section class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8" aria-labelledby="decision-heading">
                        <div class="flex flex-wrap items-center justify-between gap-4 border-b border-[#E4ECF8] pb-5">
                            <div>
                                <h2 id="decision-heading" class="text-xl font-semibold">Keputusan verifikasi admin</h2>
                                <p class="mt-1 text-sm text-slate-600">Setujui pengajuan untuk dipublikasikan, atau berikan penolakan / permintaan perbaikan beserta catatan.</p>
                            </div>
                            @if (Route::has('admin.vacancies.approve'))
                                <form method="POST" action="{{ route('admin.vacancies.approve', $vacancy->id) }}">
                                    @csrf
                                    <button type="submit" class="inline-flex cursor-pointer items-center rounded-lg bg-[#0055DF] px-5 py-2.5 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0055DF]">
                                        Setujui &amp; Publikasikan
                                    </button>
                                </form>
                            @endif
                        </div>

                        <form method="POST" action="{{ route('admin.vacancies.decide', $vacancy->id) }}" class="mt-6 space-y-6">
                            @csrf
                            @method('PATCH')

                            <fieldset>
                                <legend class="text-sm font-semibold text-[#0B1A30]">Pilihan keputusan <span class="text-red-600" aria-hidden="true">*</span></legend>
                                <div class="mt-3 grid gap-4 sm:grid-cols-2">
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 hover:border-amber-400 has-[:checked]:border-amber-500 has-[:checked]:bg-amber-50/50">
                                        <input type="radio" name="decision" value="{{ \App\Models\JobVacancy::STATUS_NEEDS_REVISION }}" @checked(old('decision') === \App\Models\JobVacancy::STATUS_NEEDS_REVISION) required class="mt-1 size-4 accent-amber-600">
                                        <span>
                                            <span class="block text-sm font-semibold text-[#0B1A30]">Minta perbaikan</span>
                                            <span class="mt-1 block text-xs leading-relaxed text-slate-600">Perusahaan diminta memperbaiki isi pengajuan dan dapat mengajukan ulang.</span>
                                        </span>
                                    </label>
                                    <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 p-4 hover:border-red-400 has-[:checked]:border-red-500 has-[:checked]:bg-red-50/50">
                                        <input type="radio" name="decision" value="{{ \App\Models\JobVacancy::STATUS_REJECTED }}" @checked(old('decision') === \App\Models\JobVacancy::STATUS_REJECTED) required class="mt-1 size-4 accent-red-600">
                                        <span>
                                            <span class="block text-sm font-semibold text-[#0B1A30]">Tolak pengajuan</span>
                                            <span class="mt-1 block text-xs leading-relaxed text-slate-600">Pengajuan tidak memenuhi ketentuan dan tidak akan tampil sebagai lowongan aktif.</span>
                                        </span>
                                    </label>
                                </div>
                            </fieldset>

                            <div>
                                <label for="decision_note" class="block text-sm font-semibold text-[#0B1A30]">
                                    Alasan / catatan untuk perusahaan <span class="text-red-600" aria-hidden="true">*</span>
                                </label>
                                <textarea
                                    id="decision_note"
                                    name="decision_note"
                                    rows="4"
                                    minlength="10"
                                    maxlength="2000"
                                    required
                                    placeholder="Tuliskan alasan penolakan atau bagian yang perlu diperbaiki oleh perusahaan (minimal 10 karakter)..."
                                    class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-[#0055DF] focus:outline-none focus:ring-2 focus:ring-blue-200"
                                >{{ old('decision_note') }}</textarea>
                                <p class="mt-2 text-xs text-slate-500">Catatan ini akan tersimpan dan ditampilkan kepada perusahaan pemilik lowongan.</p>
                            </div>

                            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                                <a href="{{ $queueUrl }}" class="inline-flex rounded-lg border border-slate-300 bg-white px-5 py-3 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</a>
                                <button type="submit" class="inline-flex cursor-pointer rounded-lg bg-[#0055DF] px-6 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0055DF]">Simpan keputusan</button>
                            </div>
                        </form>
                    </section>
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
