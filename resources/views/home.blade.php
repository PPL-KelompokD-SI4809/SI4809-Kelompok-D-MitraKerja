@extends('layouts.app')

@section('title', 'MitraKerja - Peluang Kerja untuk Masa Depan yang Lebih Baik')

@section('content')

@php
    $lowonganList = [
        [
            'id'         => 1,
            'perusahaan' => 'PT Nusantara Jaya',
            'logo'       => 'nusantara-jaya',
            'initials'   => 'NJ',
            'posted_days_ago' => 1,
            'lokasi'     => 'Jakarta Selatan',
            'posisi'     => 'Staff Administrasi',
            'tipe'       => 'Full Time',
            'sistem'     => 'On-site',
            'gaji'       => 'Rp 5.500.000 – Rp 7.000.000',
            'pendidikan' => 'D3 / S1 Semua Jurusan',
            'pengalaman' => 'Minimal 1 tahun',
            'deskripsi'  => 'Mengelola dokumen administrasi kantor, pengarsipan berkas digital, pembuatan surat resmi, serta rekonsiliasi data operasional harian perusahaan.',
        ],
        [
            'id'         => 2,
            'perusahaan' => 'PT Solusi Digital',
            'logo'       => 'solusi-digital',
            'initials'   => 'SD',
            'posted_days_ago' => 2,
            'lokasi'     => 'Bandung',
            'posisi'     => 'IT Support',
            'tipe'       => 'Full Time',
            'sistem'     => 'Hybrid',
            'gaji'       => 'Rp 6.000.000 – Rp 8.500.000',
            'pendidikan' => 'D3 / S1 Teknik Informatika / Sistem Informasi',
            'pengalaman' => 'Minimal 1–2 tahun',
            'deskripsi'  => 'Bertanggung jawab atas pemeliharaan perangkat keras, jaringan LAN/WLAN, troubleshooting sistem operasi, instalasi software, dan bantuan teknis internal.',
        ],
        [
            'id'         => 3,
            'perusahaan' => 'PT Karya Mandiri',
            'logo'       => 'karya-mandiri',
            'initials'   => 'KM',
            'posted_days_ago' => 3,
            'lokasi'     => 'Surabaya',
            'posisi'     => 'Marketing Officer',
            'tipe'       => 'Part Time',
            'sistem'     => 'Hybrid',
            'gaji'       => 'Rp 5.000.000 – Rp 7.500.000 + Insentif',
            'pendidikan' => 'SMA / SMK / D3 / S1',
            'pengalaman' => 'Fresh Graduate dipersilakan',
            'deskripsi'  => 'Mengembangkan strategi pemasaran produk, menjalin komunikasi dengan klien potensial, menyusun penawaran bisnis, dan mencapai target penjualan perusahaan.',
        ],
        [
            'id'         => 4,
            'perusahaan' => 'PT Sumber Rezeki',
            'logo'       => 'sumber-rezeki',
            'initials'   => 'SR',
            'posted_days_ago' => 5,
            'lokasi'     => 'Yogyakarta',
            'posisi'     => 'Operator Produksi',
            'tipe'       => 'Full Time',
            'sistem'     => 'Shift',
            'gaji'       => 'Rp 4.000.000 – Rp 5.200.000',
            'pendidikan' => 'SMA / SMK Sederajat',
            'pengalaman' => 'Tidak diutamakan (Pelatihan disediakan)',
            'deskripsi'  => 'Mengoperasikan mesin manufaktur sesuai SOP keselamatan kerja (K3), melakukan pemeriksaan kualitas barang hasil produksi, dan pelaporan harian.',
        ],
        [
            'id'         => 5,
            'perusahaan' => 'PT Cipta Kreatif',
            'logo'       => 'cipta-kreatif',
            'initials'   => 'CK',
            'posted_days_ago' => 2,
            'lokasi'     => 'Jakarta Pusat',
            'posisi'     => 'Desainer Grafis',
            'tipe'       => 'Full Time',
            'sistem'     => 'Hybrid',
            'gaji'       => 'Rp 5.000.000 – Rp 7.000.000',
            'pendidikan' => 'D3 / S1 Desain Komunikasi Visual',
            'pengalaman' => 'Minimal 1 tahun',
            'deskripsi'  => 'Membuat materi visual untuk kebutuhan komunikasi dan pemasaran perusahaan.',
        ],
        [
            'id'         => 6,
            'perusahaan' => 'PT Maju Bersama',
            'logo'       => 'maju-bersama',
            'initials'   => 'MB',
            'posted_days_ago' => 4,
            'lokasi'     => 'Semarang',
            'posisi'     => 'Staf Keuangan',
            'tipe'       => 'Full Time',
            'sistem'     => 'On-site',
            'gaji'       => 'Rp 4.500.000 – Rp 6.500.000',
            'pendidikan' => 'D3 / S1 Akuntansi',
            'pengalaman' => 'Minimal 1 tahun',
            'deskripsi'  => 'Membantu pencatatan transaksi, penyusunan laporan, dan administrasi keuangan.',
        ],
    ];
@endphp


@php
    $viewer = auth()->user();
    $canEditProfile = $viewer?->isJobSeeker();
    $profileUrl = $canEditProfile ? route('jobseeker.profile.edit') : route('jobseeker.register');
    $profileLinks = [
        ['#data-diri', 'Data Diri', 'M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8ZM5 21v-2a7 7 0 0 1 14 0v2'],
        ['#experience', 'Pengalaman Kerja', 'M4 7h16v13H4zM9 7V4h6v3M4 13h16m-8 0v2'],
        ['#cv', 'Unggah CV', 'M6 3h8l4 4v14H6zM14 3v5h4m-9 5h6m-6 4h6'],
    ];
    $steps = [
        ['Lengkapi Profil', 'Tambahkan data diri, pendidikan, pengalaman kerja, dan keahlian.', 'Lengkapi Profil', $canEditProfile ? $profileUrl : '#lengkapi-profil'],
        ['Unggah CV', 'Tambahkan CV untuk melengkapi profil Anda.', 'Unggah CV', $canEditProfile ? $profileUrl.'#cv' : $profileUrl],
        ['Temukan Lowongan', 'Cari sendiri berdasarkan posisi, perusahaan, atau lokasi.', 'Cari Lowongan', '#lowongan-terbaru'],
    ];
@endphp

<section id="hero" class="landing-hero relative isolate overflow-hidden bg-[#0055DF] text-white">
    <div class="landing-shell landing-hero-grid">
        <div class="landing-hero-copy">
            <h1>
                <span class="block">Peluang Kerja untuk</span>
                <span class="block">Masa Depan yang</span>
                <span class="block">Lebih Baik</span>
            </h1>
            <p>Temukan pekerjaan yang sesuai dengan keahlian dan minat Anda.</p>

            <form id="hero-search-form" onsubmit="handleSearch(event)" role="search"
                  class="flex min-h-13 items-center gap-2 rounded-xl bg-white p-1.5 text-[#0B1A30] focus-within:ring-3 focus-within:ring-sky-200">
                <svg class="ml-2 size-5 shrink-0 text-[#294777]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true">
                    <circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 5 5"/>
                </svg>
                <label class="sr-only" for="search-input">Cari lowongan, posisi, atau perusahaan</label>
                <input id="search-input" name="q" type="search" autocomplete="off" placeholder="Cari lowongan, posisi, atau perusahaan"
                       oninput="handleLiveFilter(this.value)"
                       class="min-w-0 flex-1 py-2 text-sm font-medium text-[#0B1A30] outline-none placeholder:text-[#3D5277] [&::-webkit-search-cancel-button]:appearance-none">
                <button id="btn-clear-search" type="button" onclick="clearSearch()" aria-label="Hapus pencarian"
                        class="hidden min-h-9 min-w-8 cursor-pointer rounded-md text-[#294777] hover:bg-blue-50">
                    <svg class="mx-auto size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M18 6 6 18"/></svg>
                </button>
                <button type="submit" class="min-h-10 shrink-0 cursor-pointer rounded-lg bg-[#0055DF] px-5 text-sm font-bold text-white hover:bg-[#0046B7] sm:px-8">Cari</button>
            </form>
        </div>

        <div class="landing-hero-art" aria-hidden="true">
            <img src="{{ asset('images/landing-career-portrait.webp') }}" width="1060" height="1002" alt="" fetchpriority="high">
        </div>
    </div>
</section>

<section id="lengkapi-profil" class="landing-profile">
    <div class="landing-shell landing-profile-grid">
        <div class="landing-profile-art">
            <div class="landing-profile-card">
                <p class="text-sm font-bold text-[#40547A] sm:text-base">Contoh profil</p>
                <img class="landing-avatar" src="{{ asset('images/landing-profile-avatar.webp') }}" width="320" height="320" alt="" loading="lazy">
                <p class="mt-3 text-center text-xl leading-tight font-extrabold tracking-tight text-[#0B1022] sm:text-2xl">Dewi Anggraini</p>
                <p class="mt-1 text-center text-sm font-semibold text-[#40547A]">Pencari Kerja</p>
                <div class="landing-profile-lines" aria-hidden="true">
                    @foreach ([$profileLinks[0][2], $profileLinks[1][2], 'M2 9l10-5 10 5-10 5zm4 2v5c3 3 9 3 12 0v-5'] as $path)
                        <div>
                            @include('partials.navbar-icon', ['path' => $path])
                            <span></span>
                        </div>
                    @endforeach
                </div>
            </div>

            @if (! $viewer || $canEditProfile)
                @foreach ($profileLinks as [$fragment, $label, $path])
                    <a href="{{ $profileUrl }}{{ $canEditProfile ? $fragment : '' }}" class="landing-profile-chip">
                        <span class="grid size-8 shrink-0 place-items-center rounded-lg bg-[#E8F2FF] text-[#0055DF]">
                            @include('partials.navbar-icon', ['path' => $path])
                        </span>
                        {{ $label }}
                        <svg class="ml-auto size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m9 6 6 6-6 6"/></svg>
                    </a>
                @endforeach
            @endif
        </div>

        <div class="landing-profile-copy">
            <h2 class="landing-heading text-[#0055DF]">Lengkapi Profil</h2>
            <p class="landing-description">Tampilkan keahlian, pengalaman, dan CV Anda dalam satu profil.</p>
            @if (! $viewer || $canEditProfile)
                <a class="landing-button mt-6" href="{{ $profileUrl }}">{{ $canEditProfile ? 'Buka Profil' : 'Daftar Sekarang' }}</a>
            @endif
        </div>
    </div>
</section>

<section id="lowongan-terbaru" class="landing-jobs">
    <div class="landing-shell">
        <div class="text-center">
            <h2 class="landing-heading">Temukan Peluang Kerja</h2>
            <p class="landing-description">Jelajahi lowongan berdasarkan posisi dan lokasi.</p>
            <p class="mt-2 text-xs font-medium text-[#526587]">Contoh lowongan</p>
        </div>
        <p id="job-count-badge" role="status" class="sr-only">{{ count($lowonganList) }} Lowongan</p>

        <div id="job-filters" class="mt-5 hidden flex-wrap gap-2" role="group" aria-label="Filter lowongan">
            @foreach (['all' => 'Semua', 'Full Time' => 'Full Time', 'On-site' => 'On-site', 'Hybrid' => 'Hybrid', 'Shift' => 'Shift'] as $tag => $label)
                <button type="button" data-tag="{{ $tag }}" aria-pressed="{{ $tag === 'all' ? 'true' : 'false' }}"
                        onclick="filterByTag(this.dataset.tag)" class="filter-btn cursor-pointer rounded-lg border border-blue-200 bg-white px-3 py-2 text-sm font-semibold text-[#294777] hover:border-[#0055DF] aria-pressed:border-[#0055DF] aria-pressed:bg-[#0055DF] aria-pressed:text-white">{{ $label }}</button>
            @endforeach
        </div>

        <div id="job-grid" class="landing-job-grid">
            @foreach ($lowonganList as $item)
                <article class="job-card landing-job-card"
                         data-title="{{ strtolower($item['posisi']) }}"
                         data-company="{{ strtolower($item['perusahaan']) }}"
                         data-location="{{ strtolower($item['lokasi']) }}"
                         data-tags="{{ $item['tipe'] }},{{ $item['sistem'] }}">
                    <div class="landing-job-surface">
                        <div class="flex items-center gap-3">
                            <span class="landing-company-mark" aria-hidden="true">{{ $item['initials'] }}</span>
                            <div class="min-w-0">
                                <p class="text-sm leading-tight font-medium text-[#0B1022] sm:text-base">{{ $item['perusahaan'] }}</p>
                                <p class="mt-1 text-xs leading-tight text-slate-600">{{ $item['posted_days_ago'] }} hari lalu</p>
                            </div>
                            <span class="landing-job-arrow ml-auto shrink-0" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="m10 7 5 5-5 5"/></svg></span>
                        </div>
                        <h3 id="landing-job-title-{{ $item['id'] }}" class="landing-job-title mt-2.5 text-xl leading-tight font-semibold tracking-tight text-[#0B1022] sm:text-[1.6rem]">
                            {{ $item['posisi'] }}
                        </h3>
                        <p class="mt-2 flex items-center gap-2 text-sm text-[#294777] sm:text-base">
                            <svg class="size-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 10c0 5-7 10-7 10S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/></svg>
                            {{ $item['lokasi'] }}
                        </p>
                        <p class="landing-job-tag">{{ $item['tipe'] }} · {{ $item['sistem'] }}</p>
                    </div>
                    <button type="button" aria-labelledby="landing-job-title-{{ $item['id'] }}" aria-haspopup="dialog"
                            onclick="openJobDetailModal(@js($item), this)"
                            class="absolute inset-0 z-10 cursor-pointer rounded-2xl focus-visible:outline-none"></button>
                </article>
            @endforeach
        </div>

        <div id="no-jobs-found" class="mt-5 hidden rounded-xl border border-blue-100 bg-white px-4 py-8 text-center">
            <h3 class="text-lg font-bold text-[#0B1022]">Lowongan tidak ditemukan</h3>
            <p class="mt-1 text-sm text-[#40547A]">Tidak ada lowongan yang cocok dengan “<span id="empty-query-text"></span>”.</p>
        </div>
        <div class="mt-7 text-center sm:mt-9">
            <button type="button" onclick="resetAllFilters()" aria-controls="job-filters"
                    class="landing-button landing-button-outline">Lihat Semua Lowongan</button>
        </div>
    </div>
</section>

<section id="cara-kerja" class="landing-steps">
    <div class="landing-shell">
        <h2 class="landing-heading">Langkah Mudah Menuju Peluang Kerja</h2>
        <p class="landing-description">Mulai perjalanan karier Anda dalam tiga langkah.</p>
        <ol class="landing-steps-grid">
            @foreach ($steps as [$title, $description, $label, $url])
                <li class="landing-step-card">
                    <span class="text-xl font-extrabold text-[#0055DF] sm:text-2xl" aria-hidden="true">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                    <h3 class="mt-1 text-xl leading-tight font-extrabold tracking-tight">{{ $title }}</h3>
                    <p class="mt-2 text-sm leading-relaxed text-[#294777] sm:text-base">{{ $description }}</p>
                    <a class="landing-step-link" href="{{ $url }}">
                        {{ $label }}
                        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12h15m-6-6 6 6-6 6"/></svg>
                    </a>
                </li>
            @endforeach
        </ol>
        @guest
            <div class="mt-8 text-center sm:mt-10">
                <a class="landing-button min-w-44" href="{{ route('jobseeker.register') }}">Daftar Sekarang</a>
            </div>
        @endguest
    </div>
</section>

<section id="banner-perusahaan" class="bg-white py-10 sm:py-14">
    <div class="landing-shell">
        <div class="landing-employer-card">
            <svg class="landing-skyline" viewBox="0 0 410 200" fill="none" stroke="currentColor" stroke-linejoin="round" aria-hidden="true">
                <g stroke-width="2.2">
                    <path d="M8 177h394M36 177v-36l47-13 52 12v37m-52 0v-49m52 17 48 11v21M108 135V77l46-17 35 13v104m-35 0V60m35 117V32l57-23 34 17v151M246 9v168m45 0v-76l44-14 26 9v81m-26 0V87M36 159l47-8 52 9"/>
                </g>
                <g stroke-width="1" opacity=".65">
                    <path d="M24 188h355m-283 8h218M53 169v-12m15 12v-15m29 15v-13m16 13v-11m10-75 23-8v8l-23 8zm0 16 23-7v8l-23 7zm0 16 23-6v8l-23 6zm0 17 23-5v8l-23 5zm40-53 17 6v8l-17-6zm0 17 17 5v8l-17-5zm0 17 17 4v8l-17-4zm0 17 17 3v8l-17-3zM199 40l38-13v9l-38 13zm0 17 38-11v9l-38 11zm0 17 38-9v9l-38 9zm0 17 38-8v9l-38 8zm0 17 38-6v9l-38 6zm0 17 38-5v9l-38 5zm0 17 38-3v9l-38 3zm0 17 38-1v9l-38 1zM253 29l19 8v9l-19-7zm0 17 19 7v9l-19-6zm0 17 19 6v9l-19-5zm0 17 19 5v9l-19-4zm0 17 19 4v9l-19-3zm0 17 19 3v9l-19-2zm0 17 19 2v9l-19-1zm0 17 19 1v9l-19-1zM300 108l26-7v8l-26 7zm0 14 26-6v8l-26 6zm0 14 26-5v8l-26 5zm0 14 26-3v8l-26 3zm0 14 26-2v8l-26 2zM341 101l13 4v7l-13-4zm0 14 13 3v7l-13-3zm0 14 13 2v7l-13-2zm0 14 13 1v7l-13-1z"/>
                </g>
            </svg>
            <div>
                <h2 class="landing-heading text-white">Untuk Perusahaan</h2>
                <p class="mt-2 max-w-md text-base leading-relaxed text-white">Temukan kandidat yang sesuai dengan kebutuhan perusahaan Anda.</p>
                @guest
                    <a class="landing-button landing-button-white mt-4" href="{{ route('employer.register') }}">Daftar sebagai Pemberi Kerja</a>
                @else
                    @if ($viewer->isEmployer())
                        <a class="landing-button landing-button-white mt-4" href="{{ route('dashboard.employer') }}">Buka Dashboard Perusahaan</a>
                    @endif
                @endguest
            </div>
        </div>
    </div>
</section>


<section id="tentang-kami" class="hidden target:block py-12 sm:py-16 bg-[#E9EEF5] border-y border-slate-200/80 relative overflow-hidden">

    {{-- Aksen Dekoratif Background --}}
    <div class="absolute inset-0 pointer-events-none" aria-hidden="true">
        {{-- Dot grid sudut kanan atas --}}
        <div class="absolute top-10 right-12 opacity-[0.07]" style="display:grid;grid-template-columns:repeat(5,1fr);gap:16px;">
            @for($i=0;$i<20;$i++)<div class="w-1.5 h-1.5 rounded-full bg-[#0B1A30]"></div>@endfor
        </div>
        {{-- Dot grid sudut kiri bawah --}}
        <div class="absolute bottom-14 left-10 opacity-[0.06]" style="display:grid;grid-template-columns:repeat(4,1fr);gap:16px;">
            @for($i=0;$i<12;$i++)<div class="w-1.5 h-1.5 rounded-full bg-[#334155]"></div>@endfor
        </div>
        {{-- Soft glow --}}
        <div class="absolute -bottom-20 left-1/4 w-72 h-72 rounded-full bg-blue-300/15 blur-2xl"></div>
    </div>

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 relative z-10">

        {{-- Header Section & Narasi Utama --}}
        <div class="max-w-7xl mx-auto mb-12">
            {{-- Judul --}}
            <div class="text-center mb-8">
                <p class="text-[11px] font-bold text-[#0062E3] uppercase tracking-widest mb-2">
                    TENTANG KAMI
                </p>
                <h2 class="text-3xl sm:text-4xl lg:text-[42px] font-extrabold text-[#0B1A30] tracking-tight leading-tight">
                    Membangun Ekosistem Ketenagakerjaan<br class="hidden sm:inline"> yang Lebih Baik
                </h2>
            </div>

            {{-- Narasi dalam card putih --}}
            <div class="bg-white rounded-2xl border border-slate-200/80 shadow-sm p-6 sm:p-8 lg:p-10">
                <div class="space-y-4 text-sm sm:text-[15px] text-[#475569] leading-relaxed">
                    <p class="text-[#1E293B] font-medium text-base sm:text-[16px]">
                        MitraKerja merupakan platform portal lowongan kerja yang hadir untuk membantu mempertemukan pencari kerja dengan perusahaan secara lebih mudah, efektif, dan transparan.
                    </p>
                    <div class="w-12 h-[2px] bg-[#0062E3]/30 rounded-full"></div>
                    <p>
                        Sebagai platform yang mendukung upaya peningkatan akses informasi ketenagakerjaan di Indonesia, MitraKerja selaras dengan semangat Kementerian Ketenagakerjaan Republik Indonesia (Kemnaker) dalam memperluas kesempatan kerja dan menciptakan ekosistem ketenagakerjaan yang lebih baik.
                    </p>
                    <p>
                        Melalui MitraKerja, pencari kerja dapat menemukan peluang karier yang sesuai, sementara perusahaan dapat menjangkau talenta potensial untuk memenuhi kebutuhan tenaga kerja.
                    </p>
                </div>
            </div>
        </div>

        {{-- 3 Kolom Nilai Utama (Kartu Putih Kontras Tinggi di Atas Background Abu Muda) --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 pt-2">

            {{-- Card 01 --}}
            <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/80 shadow-sm hover:border-blue-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between group">
                <div>
                    <span class="text-3xl sm:text-4xl font-extrabold text-[#0062E3] font-mono leading-none block mb-4">
                        01
                    </span>
                    <h3 class="text-sm sm:text-base font-bold text-[#0B1A30] tracking-wider uppercase mb-2">
                        Mudah & Efektif
                    </h3>
                    <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">
                        Membantu mempertemukan pencari kerja dengan perusahaan secara lebih mudah, cepat, dan transparan.
                    </p>
                </div>
            </div>

            {{-- Card 02 --}}
            <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/80 shadow-sm hover:border-amber-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between group">
                <div>
                    <span class="text-3xl sm:text-4xl font-extrabold text-[#F59E0B] font-mono leading-none block mb-4">
                        02
                    </span>
                    <h3 class="text-sm sm:text-base font-bold text-[#0B1A30] tracking-wider uppercase mb-2">
                        Sinergi Kemnaker RI
                    </h3>
                    <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">
                        Selaras dengan semangat Kementerian Ketenagakerjaan RI dalam memperluas kesempatan kerja nasional.
                    </p>
                </div>
            </div>

            {{-- Card 03 --}}
            <div class="bg-white rounded-2xl p-6 sm:p-7 border border-slate-200/80 shadow-sm hover:border-emerald-300 hover:shadow-md transition-all duration-200 flex flex-col justify-between group">
                <div>
                    <span class="text-3xl sm:text-4xl font-extrabold text-[#10B981] font-mono leading-none block mb-4">
                        03
                    </span>
                    <h3 class="text-sm sm:text-base font-bold text-[#0B1A30] tracking-wider uppercase mb-2">
                        Peluang Karier & Talenta
                    </h3>
                    <p class="text-xs sm:text-sm text-[#64748B] leading-relaxed">
                        Pencari kerja menemukan peluang karier yang sesuai, perusahaan menjangkau talenta potensial terbaik.
                    </p>
                </div>
            </div>

        </div>

    </div>
</section>

<div id="job-modal"
     class="hidden fixed inset-0 z-50 overflow-y-auto"
     role="dialog"
     aria-modal="true"
     aria-labelledby="job-modal-title">

    {{-- Backdrop --}}
    <div class="fixed inset-0 bg-gray-900/55" onclick="closeJobModal()"></div>

    <div class="relative min-h-full flex items-center justify-center p-4 sm:p-6">
        <div class="landing-job-panel relative w-full max-w-2xl bg-white rounded-3xl shadow-2xl border border-gray-100 overflow-hidden">

            {{-- Tombol Tutup --}}
            <button type="button"
                    onclick="closeJobModal()" aria-label="Tutup detail lowongan"
                    class="absolute top-5 right-5 p-2 rounded-full text-gray-400 hover:text-gray-700 hover:bg-gray-100 transition cursor-pointer z-10">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <div class="p-6 sm:p-8">
                {{-- Header --}}
                <div class="flex items-start gap-4 mb-6 pr-8">
                    <div class="w-14 h-14 rounded-2xl bg-white border border-gray-100 p-1 flex-shrink-0 shadow-sm flex items-center justify-center">
                        <img id="modal-company-logo" src="" alt="" class="w-full h-full object-contain">
                    </div>
                    <div class="min-w-0 flex-grow">
                        <div class="flex items-center gap-2 flex-wrap mb-1">
                            <h4 id="modal-company-name" class="text-sm font-bold text-gray-700"></h4>
                            <span class="rounded-md bg-blue-50 px-2 py-0.5 text-xs font-semibold text-[#0055DF]">Contoh lowongan</span>
                        </div>
                        <h3 id="job-modal-title" class="text-xl sm:text-2xl font-extrabold text-[#0B1A30] leading-tight"></h3>
                        <div class="flex flex-wrap items-center gap-3 text-xs text-gray-500 mt-2">
                            <span id="modal-job-location" class="flex items-center gap-1"></span>
                            <span id="modal-job-salary" class="font-semibold text-[#0062E3]"></span>
                        </div>
                    </div>
                </div>

                {{-- Badges --}}
                <div class="flex flex-wrap items-center gap-2 py-3.5 border-y border-gray-100 mb-6">
                    <span id="modal-badge-tipe" class="px-3 py-1 rounded-lg text-xs font-semibold bg-[#EBF3FF] text-[#0062E3]"></span>
                    <span id="modal-badge-sistem" class="px-3 py-1 rounded-lg text-xs font-semibold bg-[#EBF3FF] text-[#0062E3]"></span>
                </div>

                {{-- Konten --}}
                <div class="space-y-5 mb-8">
                    <div>
                        <h4 class="text-sm font-bold text-gray-900 mb-2">Deskripsi Pekerjaan</h4>
                        <p id="modal-job-description" class="text-sm text-gray-600 leading-relaxed"></p>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 bg-gray-50/80 p-4 rounded-2xl border border-gray-100">
                        <div>
                            <span class="text-xs text-gray-400 font-medium block mb-0.5">Pendidikan Minimal</span>
                            <span id="modal-job-education" class="text-sm font-bold text-gray-800"></span>
                        </div>
                        <div>
                            <span class="text-xs text-gray-400 font-medium block mb-0.5">Pengalaman Kerja</span>
                            <span id="modal-job-experience" class="text-sm font-bold text-gray-800"></span>
                        </div>
                    </div>
                </div>

                {{-- Aksi --}}
                <div class="flex flex-col sm:flex-row items-center gap-3 pt-5 border-t border-gray-100">
                    <button type="button"
                            id="btn-save-job"
                            onclick="toggleSaveJob()"
                            class="w-full sm:w-auto px-5 py-3 rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 text-sm font-semibold transition cursor-pointer">
                        Simpan Lowongan
                    </button>
                    <button type="button"
                            onclick="applyJob()"
                            class="w-full sm:w-auto flex-1 px-8 py-3 rounded-xl bg-[#0062E3] hover:bg-blue-700 text-white text-sm font-semibold shadow-sm transition active:scale-95 cursor-pointer">
                        Lamar Sekarang
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- MODAL 2: DAFTAR                                               --}}
{{-- ============================================================ --}}
@include('partials.login-role-dialog')

<div id="auth-modal"
     class="hidden fixed inset-0 z-50"
     role="dialog"
     aria-modal="true"
     aria-labelledby="auth-modal-title">

    <div class="fixed inset-0 bg-[#071324]/70" onclick="closeAuthModal()"></div>

    <div class="relative min-h-full flex items-center justify-center p-4 sm:p-6">
        <div class="relative w-full max-w-xl overflow-hidden rounded-3xl border border-white/20 bg-white shadow-2xl shadow-slate-950/30">

            <button type="button"
                    onclick="closeAuthModal()"
                    class="absolute top-4 right-4 p-2 rounded-full text-white/70 hover:bg-white/10 hover:text-white transition cursor-pointer z-20">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

            <div class="relative overflow-hidden bg-gradient-to-br from-[#071B38] via-[#0A3267] to-[#0062E3] px-6 py-7 sm:px-8">
                <div class="pointer-events-none absolute -right-12 -top-16 h-44 w-44 rounded-full border-[18px] border-white/10"></div>
                <div class="pointer-events-none absolute bottom-0 left-0 h-20 w-52 bg-gradient-to-r from-sky-300/15 to-transparent"></div>
                <div class="relative pr-8">
                    <p id="auth-modal-eyebrow" class="mb-2 text-[11px] font-bold tracking-[0.16em] text-sky-200">MULAI BERSAMA MITRAKERJA</p>
                    <h3 id="auth-modal-title" class="text-2xl font-extrabold tracking-tight text-white">Pilih peran Anda di MitraKerja</h3>
                    <p id="auth-modal-description" class="mt-2 text-sm leading-relaxed text-blue-100">Pilih jenis akun untuk memulai perjalanan Anda.</p>
                </div>
            </div>

            <div class="p-6 sm:p-8">
                <div class="space-y-3">
                    <button type="button"
                            id="auth-jobseeker-option"
                            onclick="chooseJobSeekerAuth()"
                            class="group flex w-full items-center gap-4 rounded-2xl border border-blue-100 bg-white px-4 py-5 text-left shadow-sm transition hover:border-[#0062E3] hover:bg-blue-50/60 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-blue-100 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:border-blue-100 disabled:hover:bg-white disabled:hover:shadow-sm">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-blue-50 text-[#0062E3] transition-transform group-hover:scale-105">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="text-sm font-bold text-slate-900 transition-colors group-hover:text-[#0062E3]">Pencari Kerja</h4>
                            <p id="auth-jobseeker-copy" class="mt-1 text-xs leading-relaxed text-slate-500">Buat akun untuk mulai mencari peluang kerja.</p>
                        </div>
                        <span id="auth-jobseeker-arrow" class="shrink-0 text-slate-400 transition-transform group-hover:translate-x-1 group-hover:text-[#0062E3]">&rarr;</span>
                    </button>

                    <button type="button"
                            id="auth-employer-option"
                            onclick="chooseEmployerAuth()"
                            class="group flex w-full items-center gap-4 rounded-2xl border border-slate-200 bg-white px-4 py-5 text-left shadow-sm transition hover:border-amber-300 hover:bg-amber-50/40 hover:shadow-md focus:outline-none focus:ring-4 focus:ring-amber-100 disabled:cursor-not-allowed disabled:opacity-60 disabled:hover:border-slate-200 disabled:hover:bg-white disabled:hover:shadow-sm">
                        <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-600">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
                            </svg>
                        </div>
                        <div class="min-w-0 flex-1">
                            <h4 class="text-sm font-bold text-slate-700 transition-colors group-hover:text-amber-700">Pemberi Kerja / Perusahaan</h4>
                            <p id="auth-employer-copy" class="mt-1 text-xs leading-relaxed text-slate-500">Buat akun untuk kebutuhan rekrutmen perusahaan.</p>
                        </div>
                        <span id="auth-employer-arrow" class="shrink-0 text-slate-400 transition-transform group-hover:translate-x-1 group-hover:text-amber-600">&rarr;</span>
                    </button>
                </div>

                <p class="mt-5 text-center text-[11px] leading-relaxed text-slate-400">
                    Akses Administrator dikelola secara internal.
                </p>
            </div>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- TOAST NOTIFIKASI                                             --}}
{{-- ============================================================ --}}
<div id="toast-notification"
     class="fixed bottom-6 right-6 z-[60] translate-y-2 opacity-0 motion-safe:transition-[opacity,translate] motion-safe:duration-150 motion-reduce:translate-y-0 pointer-events-none"
     aria-live="polite">
    <div class="flex items-center gap-3 bg-[#0F172A] text-white px-5 py-3.5 rounded-2xl shadow-xl text-sm font-medium border border-white/10">
        <span id="toast-icon" class="w-2 h-2 rounded-full bg-emerald-400 flex-shrink-0"></span>
        <span id="toast-message">Notifikasi</span>
    </div>
</div>

@endsection

@push('scripts')
<script>
// ===== State =====
let currentTag    = 'all';
let currentSearch = '';
let currentModalJob  = null;
let currentJobTrigger = null;
let savedJobIds   = new Set();
let toastTimer    = null;
let scrollLockState = null;

// Menahan scroll tanpa mengubah lebar area konten ketika scrollbar hilang.
function lockPageScroll() {
    if (scrollLockState) return;

    const body = document.body;
    const currentPadding = Number.parseFloat(window.getComputedStyle(body).paddingRight) || 0;
    const scrollbarWidth = window.innerWidth - document.documentElement.clientWidth;

    scrollLockState = {
        overflow: body.style.overflow,
        paddingRight: body.style.paddingRight,
    };

    body.style.overflow = 'hidden';
    if (scrollbarWidth > 0) {
        body.style.paddingRight = `${currentPadding + scrollbarWidth}px`;
    }
}

function unlockPageScroll() {
    if (!scrollLockState) return;

    document.body.style.overflow = scrollLockState.overflow;
    document.body.style.paddingRight = scrollLockState.paddingRight;
    scrollLockState = null;
}

// ===== Toast =====
function showToast(message, isSuccess = true) {
    const toast   = document.getElementById('toast-notification');
    const msgEl   = document.getElementById('toast-message');
    const iconEl  = document.getElementById('toast-icon');

    if (toastTimer) clearTimeout(toastTimer);

    msgEl.textContent = message;
    iconEl.className  = `w-2 h-2 rounded-full flex-shrink-0 ${isSuccess ? 'bg-emerald-400' : 'bg-blue-400'}`;

    toast.classList.remove('translate-y-2', 'opacity-0', 'pointer-events-none');
    toast.classList.add('translate-y-0', 'opacity-100', 'pointer-events-auto');

    toastTimer = setTimeout(() => {
        toast.classList.remove('translate-y-0', 'opacity-100', 'pointer-events-auto');
        toast.classList.add('translate-y-2', 'opacity-0', 'pointer-events-none');
    }, 3200);
}

// ===== Search =====
const compactSearch = window.matchMedia('(max-width: 30rem)');
const searchInput = document.getElementById('search-input');

function updateSearchPlaceholder() {
    searchInput.placeholder = compactSearch.matches
        ? 'Cari lowongan atau posisi'
        : 'Cari lowongan, posisi, atau perusahaan';
}

updateSearchPlaceholder();
compactSearch.addEventListener('change', updateSearchPlaceholder);

function handleLiveFilter(query) {
    currentSearch = query.trim().toLowerCase();
    const clearBtn = document.getElementById('btn-clear-search');
    if (clearBtn) clearBtn.classList.toggle('hidden', currentSearch.length === 0);
    applyFilters();
}

function handleSearch(e) {
    e.preventDefault();
    const input = document.getElementById('search-input');
    handleLiveFilter(input.value);
    document.getElementById('lowongan-terbaru')?.scrollIntoView();
}

function clearSearch() {
    const input = document.getElementById('search-input');
    input.value = '';
    handleLiveFilter('');
    input.focus();
}

// ===== Filter =====
function filterByTag(tag) {
    currentTag = tag;
    document.querySelectorAll('.filter-btn').forEach(button => {
        button.setAttribute('aria-pressed', String(button.dataset.tag === tag));
    });
    applyFilters();
}

function applyFilters() {
    const cards = document.querySelectorAll('.job-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const title    = card.dataset.title    || '';
        const company  = card.dataset.company  || '';
        const location = card.dataset.location || '';
        const tags     = (card.dataset.tags    || '').split(',');

        const matchSearch = currentSearch === '' ||
            title.includes(currentSearch) ||
            company.includes(currentSearch) ||
            location.includes(currentSearch);

        const matchTag = currentTag === 'all' || tags.includes(currentTag);

        if (matchSearch && matchTag) {
            card.classList.remove('hidden');
            visibleCount++;
        } else {
            card.classList.add('hidden');
        }
    });

    const countBadge = document.getElementById('job-count-badge');
    if (countBadge) countBadge.textContent = `${visibleCount} Lowongan`;

    const noJobs = document.getElementById('no-jobs-found');
    const emptyText = document.getElementById('empty-query-text');
    if (noJobs) noJobs.classList.toggle('hidden', visibleCount > 0);
    if (emptyText) emptyText.textContent = currentSearch || currentTag;
}

function resetAllFilters() {
    currentTag    = 'all';
    currentSearch = '';
    const input   = document.getElementById('search-input');
    if (input) input.value = '';
    document.getElementById('btn-clear-search')?.classList.add('hidden');

    const filters = document.getElementById('job-filters');
    filters.classList.remove('hidden');
    filters.classList.add('flex');
    filterByTag('all');
    filters.querySelector('button')?.focus({ preventScroll: true });
    document.getElementById('lowongan-terbaru')?.scrollIntoView();
    showToast('Semua lowongan ditampilkan');
}

// ===== Modal Detail Lowongan =====
function openJobDetailModal(job, trigger) {
    currentModalJob = job;
    currentJobTrigger = trigger;

    const baseUrl = '{{ asset("images/company-") }}';
    document.getElementById('modal-company-logo').src   = baseUrl + job.logo + '.png';
    document.getElementById('modal-company-logo').alt   = 'Logo ' + job.perusahaan;
    document.getElementById('modal-company-name').textContent = job.perusahaan;
    document.getElementById('job-modal-title').textContent    = job.posisi;
    document.getElementById('modal-job-salary').textContent   = job.gaji;
    document.getElementById('modal-badge-tipe').textContent   = job.tipe;
    document.getElementById('modal-badge-sistem').textContent = job.sistem;
    document.getElementById('modal-job-description').textContent = job.deskripsi;
    document.getElementById('modal-job-education').textContent   = job.pendidikan;
    document.getElementById('modal-job-experience').textContent  = job.pengalaman;

    const locEl = document.getElementById('modal-job-location');
    locEl.innerHTML = `
        <svg class="w-3.5 h-3.5 text-gray-400 flex-shrink-0" fill="currentColor" viewBox="0 0 20 20">
            <path fill-rule="evenodd" d="M5.05 4.05a7 7 0 119.9 9.9L10 18.9l-4.95-4.95a7 7 0 010-9.9zM10 11a2 2 0 100-4 2 2 0 000 4z" clip-rule="evenodd"/>
        </svg>
        <span>${job.lokasi}</span>`;

    updateSaveButton();
    const modal = document.getElementById('job-modal');
    modal.classList.remove('hidden');
    lockPageScroll();
    modal.querySelector('button')?.focus();
}

function closeJobModal() {
    const modal = document.getElementById('job-modal');
    if (modal.classList.contains('hidden')) return;
    modal.classList.add('hidden');
    unlockPageScroll();
    currentJobTrigger?.focus({ preventScroll: true });
}

function toggleSaveJob() {
    if (!currentModalJob) return;
    const id = currentModalJob.id;
    if (savedJobIds.has(id)) {
        savedJobIds.delete(id);
        showToast('Lowongan dihapus dari daftar simpan');
    } else {
        savedJobIds.add(id);
        showToast('Lowongan berhasil disimpan!');
    }
    updateSaveButton();
}

function updateSaveButton() {
    const btn = document.getElementById('btn-save-job');
    if (!btn || !currentModalJob) return;
    if (savedJobIds.has(currentModalJob.id)) {
        btn.textContent = '★ Tersimpan';
        btn.className   = 'w-full sm:w-auto px-5 py-3 rounded-xl bg-amber-50 border border-amber-200 text-amber-700 text-sm font-semibold transition cursor-pointer';
    } else {
        btn.textContent = 'Simpan Lowongan';
        btn.className   = 'w-full sm:w-auto px-5 py-3 rounded-xl border border-gray-200 text-gray-700 hover:bg-gray-50 text-sm font-semibold transition cursor-pointer';
    }
}

function applyJob() {
    closeJobModal();
    showToast('Lamaran belum tersedia untuk contoh lowongan ini.', false);
}

// ===== Pilihan jenis akun =====
let authModalMode = 'daftar';

function openAuthModal(mode) {
    authModalMode = mode === 'masuk' ? 'masuk' : 'daftar';

    const isRegistration = authModalMode === 'daftar';
    const titleEl = document.getElementById('auth-modal-title');
    const eyebrowEl = document.getElementById('auth-modal-eyebrow');
    const descriptionEl = document.getElementById('auth-modal-description');
    const jobseekerOption = document.getElementById('auth-jobseeker-option');
    const employerOption = document.getElementById('auth-employer-option');
    const jobseekerCopy = document.getElementById('auth-jobseeker-copy');
    const jobseekerArrow = document.getElementById('auth-jobseeker-arrow');
    const employerCopy = document.getElementById('auth-employer-copy');
    const employerArrow = document.getElementById('auth-employer-arrow');

    eyebrowEl.textContent = isRegistration ? 'MULAI BERSAMA MITRAKERJA' : 'AKSES MITRAKERJA';
    titleEl.textContent = isRegistration
        ? 'Pilih peran Anda di MitraKerja'
        : 'Masuk ke MitraKerja';
    descriptionEl.textContent = isRegistration
        ? 'Pilih jenis akun untuk memulai perjalanan Anda.'
        : 'Fitur masuk sedang dipersiapkan. Pilihan peran ditampilkan untuk alur yang akan datang.';

    jobseekerOption.disabled = !isRegistration;
    employerOption.disabled = !isRegistration;
    jobseekerCopy.textContent = isRegistration
        ? 'Buat akun untuk mulai mencari peluang kerja.'
        : 'Akses masuk pencari kerja belum tersedia pada versi ini.';
    jobseekerArrow.classList.toggle('opacity-0', !isRegistration);
    employerCopy.textContent = isRegistration
        ? 'Buat akun untuk kebutuhan rekrutmen perusahaan.'
        : 'Akses masuk perusahaan belum tersedia pada versi ini.';
    employerArrow.classList.toggle('opacity-0', !isRegistration);

    document.getElementById('auth-modal').classList.remove('hidden');
    lockPageScroll();
}

function closeAuthModal() {
    document.getElementById('auth-modal').classList.add('hidden');
    unlockPageScroll();
}

function chooseJobSeekerAuth() {
    if (authModalMode === 'daftar') {
        window.location.href = '{{ route('jobseeker.register') }}';
    }
}

function chooseEmployerAuth() {
    if (authModalMode === 'daftar') {
        window.location.href = '{{ route('employer.register') }}';
    }
}

// ===== Keyboard ESC =====
const loginRoleDialog = document.getElementById('login-role-dialog');
let loginRoleTrigger;

function openLoginRoleDialog(trigger) {
    loginRoleTrigger = trigger;
    trigger.focus();
    loginRoleDialog.showModal();
    lockPageScroll();
}

loginRoleDialog.addEventListener('click', event => {
    if (event.target === loginRoleDialog) loginRoleDialog.close();
});

loginRoleDialog.addEventListener('close', () => {
    unlockPageScroll();
    loginRoleTrigger?.focus();
});

document.addEventListener('keydown', e => {
    if (e.key === 'Escape' && !loginRoleDialog.open) {
        closeJobModal();
        closeAuthModal();
    }
});
</script>
@endpush
