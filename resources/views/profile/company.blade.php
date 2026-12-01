<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Profil Perusahaan - MitraKerja</title>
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

        <header class="mb-6 mt-5">
            <h1 class="text-2xl font-bold tracking-tight sm:text-3xl">Profil Perusahaan</h1>
            <p class="mt-2 text-sm leading-relaxed text-slate-600">Kelola informasi dasar perusahaan untuk kebutuhan rekrutmen.</p>
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="company-data">
            <h2 id="company-data" class="text-xl font-bold tracking-tight">Data Perusahaan</h2>

            @error('profile')
                <p class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

            @if ($profileUnavailable ?? false)
                <p class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">Profil perusahaan belum dapat dimuat. Silakan coba lagi.</p>
            @else
                @if (session('status'))
                    <p class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">{{ session('status') }}</p>
                @endif

                @php
                    $fields = [
                        'company_name' => ['Nama perusahaan', 'text', 255, true, 'organization'],
                        'industry' => ['Bidang usaha', 'text', 255, true, null],
                        'address' => ['Alamat perusahaan', 'textarea', 500, true, 'street-address'],
                        'contact_email' => ['Email perusahaan', 'email', 255, false, 'email'],
                        'phone' => ['Nomor telepon', 'tel', 30, false, 'tel'],
                        'website' => ['Situs web', 'url', 255, false, 'url'],
                        'description' => ['Deskripsi perusahaan', 'textarea', 2000, false, null],
                    ];
                    $inputClass = 'w-full rounded-xl border px-4 py-3 text-sm outline-none focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100';
                @endphp

                <form action="{{ route('employer.profile.update') }}" method="POST" class="mt-6">
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach ($fields as $name => [$label, $type, $maxLength, $required, $autocomplete])
                            @php
                                $value = old($name, $profile?->{$name});
                                $value = is_string($value) ? $value : '';
                                $invalid = $errors->has($name);
                                $class = $inputClass.($invalid ? ' border-red-500' : ' border-slate-300');
                            @endphp
                            <div @class(['min-w-0', 'sm:col-span-2' => in_array($type, ['textarea', 'url'])])>
                                <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">
                                    {{ $label }}
                                    @if ($required)
                                        <span class="font-normal text-slate-600">(wajib)</span>
                                    @endif
                                </label>

                                @if ($type === 'textarea')
                                    <textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="{{ $maxLength }}"
                                              class="{{ $class }} resize-y"
                                              @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                                              @required($required)
                                              @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>{{ $value }}</textarea>
                                @else
                                    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ $value }}"
                                           maxlength="{{ $maxLength }}" class="{{ $class }}"
                                           @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                                           @if ($type === 'url') placeholder="https://contoh.co.id" @endif
                                           @required($required)
                                           @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
                                @endif

                                @error($name)
                                    <p id="{{ $name }}-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="mt-6 w-full cursor-pointer rounded-xl bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3] sm:w-auto">Simpan Profil Perusahaan</button>
                </form>
            @endif
        </section>
    </main>
</body>
</html>
