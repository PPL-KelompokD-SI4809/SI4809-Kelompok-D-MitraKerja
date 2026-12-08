<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Buat Lowongan - MitraKerja</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-50 font-sans text-[#0B1A30] antialiased">
    @include('partials.auth-header')

    <main class="mx-auto w-full max-w-3xl px-4 py-8 sm:px-6 sm:py-12">
        <a href="{{ route('dashboard.employer') }}" class="inline-flex items-center gap-2 rounded-sm text-sm font-semibold text-[#0062E3] hover:underline focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]">
            <span aria-hidden="true">←</span> Kembali ke dashboard
        </a>

        <header class="mt-5 mb-6">
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Buat Lowongan</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">Siapkan detail pekerjaan serta persyaratan dan kualifikasi untuk calon pelamar.</p>
        </header>

        @if ($errors->any())
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert" tabindex="-1" autofocus>
                {{ $errors->first('action') ?: 'Periksa kolom yang ditandai, lalu coba lagi.' }}
            </div>
        @endif

        @if (session('vacancy_form_notice'))
            <p class="mb-5 rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-blue-900" role="status" tabindex="-1" autofocus>{{ session('vacancy_form_notice') }}</p>
        @endif

        <form action="{{ route('employer.vacancies.check') }}" method="POST" class="space-y-5" novalidate>
            @csrf

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="job-details-heading">
                <div class="mb-5 flex flex-wrap items-baseline justify-between gap-2">
                    <h2 id="job-details-heading" class="text-xl font-bold tracking-tight">Detail pekerjaan</h2>
                    <p class="text-xs text-slate-600">Tanda <span class="font-semibold text-red-700">*</span> berarti wajib untuk pengajuan.</p>
                </div>

                <div class="grid gap-5 sm:grid-cols-2">
                    @include('vacancies.field', ['name' => 'title', 'label' => 'Nama posisi', 'limit' => $shortTextLimit, 'placeholder' => 'Contoh: Staf Administrasi'])
                    @include('vacancies.field', ['name' => 'location', 'label' => 'Lokasi kerja', 'limit' => $shortTextLimit, 'placeholder' => 'Contoh: Jakarta Selatan'])
                    @include('vacancies.field', ['name' => 'employment_type', 'label' => 'Tipe pekerjaan', 'options' => $employmentTypes, 'placeholder' => 'Pilih tipe pekerjaan'])
                    @include('vacancies.field', ['name' => 'work_arrangement', 'label' => 'Sistem kerja', 'options' => $workArrangements, 'placeholder' => 'Pilih sistem kerja'])
                </div>
                <div class="mt-5">
                    @include('vacancies.field', ['name' => 'description', 'label' => 'Deskripsi pekerjaan', 'limit' => $detailLimit, 'multiline' => true, 'placeholder' => 'Jelaskan tanggung jawab utama dalam posisi ini.'])
                </div>
            </section>

            <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="qualifications-heading">
                <h2 id="qualifications-heading" class="mb-5 text-xl font-bold tracking-tight">Persyaratan dan kualifikasi</h2>
                <div class="grid gap-5">
                    @include('vacancies.field', ['name' => 'requirements', 'label' => 'Persyaratan', 'limit' => $detailLimit, 'multiline' => true, 'placeholder' => 'Contoh: Bersedia bekerja pada akhir pekan.'])
                    @include('vacancies.field', ['name' => 'qualifications', 'label' => 'Kualifikasi', 'limit' => $detailLimit, 'multiline' => true, 'placeholder' => 'Contoh: Minimal D3 dan mampu menggunakan Microsoft Excel.'])
                </div>
            </section>

            <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6 lg:flex-row lg:justify-between">
                <p id="vacancy-action-hint" class="max-w-sm text-sm leading-relaxed text-slate-600">
                    Kedua tombol memeriksa isian. Penyimpanan draft dan pengiriman untuk verifikasi belum tersedia.
                </p>
                <div class="flex flex-col justify-end gap-3 sm:flex-row">
                    <button type="submit" name="action" value="draft" aria-describedby="vacancy-action-hint" class="cursor-pointer rounded-xl border border-slate-300 px-5 py-3 text-sm font-semibold whitespace-nowrap text-[#0B1A30] hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]">Simpan Draft</button>
                    <button type="submit" name="action" value="submit" aria-describedby="vacancy-action-hint" class="cursor-pointer rounded-xl bg-[#0062E3] px-5 py-3 text-sm font-semibold whitespace-nowrap text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]">Ajukan Lowongan</button>
                </div>
            </div>
        </form>
    </main>
</body>
</html>
