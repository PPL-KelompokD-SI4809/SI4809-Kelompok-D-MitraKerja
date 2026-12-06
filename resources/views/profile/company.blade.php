<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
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
            <p class="mt-2 text-sm leading-relaxed text-slate-600">Kelola informasi dasar dan kontak perusahaan untuk kebutuhan rekrutmen.</p>
        </header>

        <section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="company-data">
            <div class="flex flex-wrap items-baseline justify-between gap-2">
                <h2 id="company-data" class="text-xl font-bold tracking-tight">Data Perusahaan</h2>
                @if (! ($profileUnavailable ?? false))
                    <p class="text-xs text-slate-600">
                        Kolom bertanda <span class="font-semibold text-red-600" aria-hidden="true">*</span> wajib diisi.
                    </p>
                @endif
            </div>

            <div id="company-profile-error"
                 @if (! $errors->has('profile')) hidden @endif
                 class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700"
                 role="alert"
                 tabindex="-1">{{ $errors->first('profile') }}</div>

            @if ($profileUnavailable ?? false)
                <div class="mt-6 rounded-xl border border-red-200 bg-red-50 px-4 py-4 text-sm text-red-700" role="alert">
                    <p>Profil perusahaan belum dapat dimuat. Silakan coba lagi.</p>
                    <a href="{{ route('employer.profile.edit') }}"
                       id="reload-profile-button"
                       class="mt-3 inline-flex items-center gap-2 rounded-lg border border-red-300 bg-white px-3.5 py-2 text-xs font-semibold text-red-700 hover:bg-red-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]">
                        Muat Ulang Profil
                    </a>
                </div>
            @else
                <div id="company-profile-status"
                     @if (! session('status')) hidden @endif
                     class="mt-6 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800"
                     role="status"
                     tabindex="-1">{{ session('status') }}</div>

                @php
                    $fields = [
                        'company_name' => [
                            'label' => 'Nama perusahaan',
                            'type' => 'text',
                            'maxLength' => 255,
                            'required' => true,
                            'autocomplete' => 'organization',
                            'placeholder' => 'Contoh: PT Mitra Kerja Nusantara',
                            'hint' => null,
                        ],
                        'industry' => [
                            'label' => 'Bidang usaha',
                            'type' => 'text',
                            'maxLength' => 255,
                            'required' => true,
                            'autocomplete' => null,
                            'placeholder' => 'Contoh: Teknologi Informasi',
                            'hint' => null,
                        ],
                        'address' => [
                            'label' => 'Alamat perusahaan',
                            'type' => 'textarea',
                            'maxLength' => 500,
                            'required' => true,
                            'autocomplete' => 'street-address',
                            'placeholder' => 'Contoh: Jl. Jenderal Sudirman No. 10, Jakarta',
                            'hint' => null,
                        ],
                        'contact_email' => [
                            'label' => 'Email perusahaan',
                            'type' => 'email',
                            'maxLength' => 255,
                            'required' => false,
                            'autocomplete' => 'email',
                            'placeholder' => 'hrd@perusahaan.co.id',
                            'hint' => null,
                        ],
                        'phone' => [
                            'label' => 'Nomor telepon',
                            'type' => 'tel',
                            'maxLength' => 30,
                            'required' => false,
                            'autocomplete' => 'tel',
                            'placeholder' => '081234567890 atau +6281234567890',
                            'hint' => 'Format Indonesia: diawali 08 atau +62 (9–15 digit).',
                        ],
                        'website' => [
                            'label' => 'Situs web',
                            'type' => 'url',
                            'maxLength' => 255,
                            'required' => false,
                            'autocomplete' => 'url',
                            'placeholder' => 'https://contoh.co.id',
                            'hint' => 'Awali dengan https:// atau http://.',
                        ],
                        'description' => [
                            'label' => 'Deskripsi perusahaan',
                            'type' => 'textarea',
                            'maxLength' => 2000,
                            'required' => false,
                            'autocomplete' => null,
                            'placeholder' => 'Ceritakan secara singkat profil dan bidang fokus perusahaan Anda.',
                            'hint' => 'Maksimal 2000 karakter.',
                        ],
                    ];
                    $inputClass = 'w-full rounded-xl border px-4 py-3 text-sm outline-none focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100';
                @endphp

                <form id="company-profile-form"
                      action="{{ route('employer.profile.update') }}"
                      method="POST"
                      class="mt-6"
                      novalidate>
                    @csrf
                    @method('PATCH')

                    <div class="grid gap-5 sm:grid-cols-2">
                        @foreach ($fields as $name => $field)
                            @php
                                $value = old($name, $profile?->{$name});
                                $value = is_string($value) ? $value : '';
                                $invalid = $errors->has($name);
                                $class = $inputClass.($invalid ? ' border-red-500' : ' border-slate-300');
                                $describedBy = collect([
                                    $field['hint'] ? $name.'-hint' : null,
                                    $invalid ? $name.'-error' : null,
                                ])->filter()->implode(' ');
                            @endphp
                            <div data-field-wrapper="{{ $name }}" @class(['min-w-0', 'sm:col-span-2' => in_array($field['type'], ['textarea', 'url'], true)])>
                                <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">
                                    {{ $field['label'] }}
                                    @if ($field['required'])
                                        <span class="text-red-600" aria-hidden="true">*</span>
                                        <span class="font-normal text-slate-600">(wajib diisi)</span>
                                    @else
                                        <span class="font-normal text-slate-600">(opsional)</span>
                                    @endif
                                </label>

                                @if ($field['type'] === 'textarea')
                                    <textarea id="{{ $name }}"
                                              name="{{ $name }}"
                                              rows="3"
                                              maxlength="{{ $field['maxLength'] }}"
                                              placeholder="{{ $field['placeholder'] }}"
                                              class="{{ $class }} resize-y"
                                              @if ($field['autocomplete']) autocomplete="{{ $field['autocomplete'] }}" @endif
                                              @if ($field['required']) required aria-required="true" @endif
                                              @if ($invalid) aria-invalid="true" @endif
                                              @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>{{ $value }}</textarea>
                                @else
                                    <input id="{{ $name }}"
                                           name="{{ $name }}"
                                           type="{{ $field['type'] }}"
                                           value="{{ $value }}"
                                           maxlength="{{ $field['maxLength'] }}"
                                           placeholder="{{ $field['placeholder'] }}"
                                           class="{{ $class }}"
                                           @if ($field['autocomplete']) autocomplete="{{ $field['autocomplete'] }}" @endif
                                           @if ($field['required']) required aria-required="true" @endif
                                           @if ($invalid) aria-invalid="true" @endif
                                           @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
                                @endif

                                @if ($field['hint'])
                                    <p id="{{ $name }}-hint" class="mt-1.5 text-xs text-slate-600">{{ $field['hint'] }}</p>
                                @endif

                                @error($name)
                                    <p id="{{ $name }}-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                                @enderror
                            </div>
                        @endforeach
                    </div>

                    <div class="mt-6 flex flex-wrap items-center gap-3">
                        <button id="company-profile-submit"
                                type="submit"
                                class="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-[#0062E3] px-5 py-3 text-sm font-semibold text-white transition hover:bg-blue-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3] disabled:cursor-not-allowed disabled:opacity-70 sm:w-auto">
                            <svg id="company-profile-spinner" class="hidden size-4 animate-spin" viewBox="0 0 24 24" fill="none" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                            </svg>
                            <span id="company-profile-submit-label">Simpan Profil Perusahaan</span>
                        </button>
                    </div>
                </form>
            @endif
        </section>
    </main>

    @if ($profileUnavailable ?? false)
        <script>
            (function () {
                const reloadBtn = document.getElementById('reload-profile-button');
                if (reloadBtn) {
                    reloadBtn.addEventListener('click', function () {
                        reloadBtn.textContent = 'Memuat ulang...';
                        reloadBtn.setAttribute('aria-disabled', 'true');
                    });
                }
            })();
        </script>
    @else
        <script>
            (function () {
                const form = document.getElementById('company-profile-form');
                if (!form) {
                    return;
                }

                const submitButton = document.getElementById('company-profile-submit');
                const submitSpinner = document.getElementById('company-profile-spinner');
                const submitLabel = document.getElementById('company-profile-submit-label');
                const defaultSubmitLabel = submitLabel ? submitLabel.textContent.trim() : 'Simpan';
                const errorBanner = document.getElementById('company-profile-error');
                const statusBanner = document.getElementById('company-profile-status');

            const fieldRules = {
                company_name: { label: 'nama perusahaan', required: true, maxLength: 255 },
                industry: { label: 'bidang usaha', required: true, maxLength: 255 },
                address: { label: 'alamat perusahaan', required: true, maxLength: 500 },
                contact_email: { label: 'email perusahaan', required: false, maxLength: 255, type: 'email' },
                phone: { label: 'nomor telepon', required: false, maxLength: 30, type: 'phone' },
                website: { label: 'situs web', required: false, maxLength: 255, type: 'url' },
                description: { label: 'deskripsi perusahaan', required: false, maxLength: 2000 },
            };

            let isSubmitting = false;

            function setBanner(bannerEl, message) {
                if (!bannerEl) {
                    return;
                }
                if (message) {
                    bannerEl.textContent = message;
                    bannerEl.hidden = false;
                } else {
                    bannerEl.textContent = '';
                    bannerEl.hidden = true;
                }
            }

            function syncDescribedBy(input, name, hasError) {
                const ids = [];
                if (document.getElementById(name + '-hint')) {
                    ids.push(name + '-hint');
                }
                if (hasError) {
                    ids.push(name + '-error');
                }
                if (ids.length > 0) {
                    input.setAttribute('aria-describedby', ids.join(' '));
                } else {
                    input.removeAttribute('aria-describedby');
                }
            }

            function setFieldError(name, message) {
                const input = form.querySelector('[name="' + name + '"]');
                const wrapper = form.querySelector('[data-field-wrapper="' + name + '"]');
                if (!input || !wrapper) {
                    return;
                }

                let errorEl = document.getElementById(name + '-error');

                if (message) {
                    if (!errorEl) {
                        errorEl = document.createElement('p');
                        errorEl.id = name + '-error';
                        errorEl.className = 'mt-2 text-sm text-red-700';
                        errorEl.setAttribute('role', 'alert');
                        wrapper.appendChild(errorEl);
                    }
                    errorEl.textContent = message;
                    input.classList.remove('border-slate-300');
                    input.classList.add('border-red-500');
                    input.setAttribute('aria-invalid', 'true');
                    syncDescribedBy(input, name, true);
                } else {
                    if (errorEl) {
                        errorEl.remove();
                    }
                    input.classList.remove('border-red-500');
                    input.classList.add('border-slate-300');
                    input.removeAttribute('aria-invalid');
                    syncDescribedBy(input, name, false);
                }
            }

            function isValidIndonesianPhone(value) {
                if (!/^\+?[0-9\s().-]+$/.test(value)) {
                    return false;
                }

                const normalized = value.replace(/[\s().-]/g, '');
                if (!/^(08|\+62)/.test(normalized)) {
                    return false;
                }

                const digits = normalized.replace(/\D/g, '');
                return digits.length >= 9 && digits.length <= 15;
            }

            function isValidHttpUrl(value) {
                try {
                    const parsed = new URL(value);
                    if (parsed.protocol !== 'http:' && parsed.protocol !== 'https:') {
                        return false;
                    }
                    return parsed.hostname === 'localhost' || parsed.hostname.includes('.');
                } catch {
                    return false;
                }
            }

            function validateField(name) {
                const input = form.querySelector('[name="' + name + '"]');
                const rule = fieldRules[name];
                if (!input || !rule) {
                    return null;
                }

                const trimmed = input.value.trim();

                if (rule.required && trimmed === '') {
                    return 'Kolom ' + rule.label + ' wajib diisi.';
                }

                if (trimmed !== '' && rule.maxLength && trimmed.length > rule.maxLength) {
                    return 'Kolom ' + rule.label + ' maksimal ' + rule.maxLength + ' karakter.';
                }

                if (trimmed !== '' && rule.type === 'email') {
                    if (!/^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/.test(trimmed)) {
                        return 'Masukkan alamat email perusahaan yang valid.';
                    }
                }

                if (trimmed !== '' && rule.type === 'phone') {
                    if (!isValidIndonesianPhone(trimmed)) {
                        return 'Masukkan nomor telepon Indonesia yang valid (diawali 08 atau +62, 9–15 digit).';
                    }
                }

                if (trimmed !== '' && rule.type === 'url') {
                    if (!isValidHttpUrl(trimmed)) {
                        return 'Masukkan URL situs web yang valid dan dimulai dengan https:// atau http://.';
                    }
                }

                return null;
            }

            function validateAll() {
                let firstInvalidInput = null;
                let hasErrors = false;

                Object.keys(fieldRules).forEach(function (name) {
                    const errorMessage = validateField(name);
                    setFieldError(name, errorMessage);
                    if (errorMessage) {
                        hasErrors = true;
                        if (!firstInvalidInput) {
                            firstInvalidInput = form.querySelector('[name="' + name + '"]');
                        }
                    }
                });

                if (firstInvalidInput) {
                    firstInvalidInput.focus();
                }

                return !hasErrors;
            }

            function setLoadingState(loading) {
                isSubmitting = loading;
                submitButton.disabled = loading;
                form.setAttribute('aria-busy', loading ? 'true' : 'false');
                if (submitSpinner) {
                    submitSpinner.classList.toggle('hidden', !loading);
                }
                if (submitLabel) {
                    submitLabel.textContent = loading ? 'Menyimpan...' : defaultSubmitLabel;
                }
            }

            Object.keys(fieldRules).forEach(function (name) {
                const input = form.querySelector('[name="' + name + '"]');
                if (!input) {
                    return;
                }
                input.addEventListener('input', function () {
                    if (document.getElementById(name + '-error')) {
                        setFieldError(name, validateField(name));
                    }
                });
                input.addEventListener('blur', function () {
                    if (input.value.trim() !== '' || document.getElementById(name + '-error')) {
                        setFieldError(name, validateField(name));
                    }
                });
            });

            form.addEventListener('submit', async function (event) {
                if (isSubmitting) {
                    event.preventDefault();
                    return;
                }

                setBanner(errorBanner, '');
                setBanner(statusBanner, '');

                if (!validateAll()) {
                    event.preventDefault();
                    return;
                }

                if (typeof window.fetch !== 'function' || typeof window.FormData !== 'function') {
                    setLoadingState(true);
                    return;
                }

                event.preventDefault();
                setLoadingState(true);

                try {
                    const response = await window.fetch(form.action, {
                        method: 'POST',
                        body: new window.FormData(form),
                        credentials: 'same-origin',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'application/json, text/html',
                        },
                    });

                    if (response.status === 422) {
                        const data = await response.json().catch(function () {
                            return {};
                        });
                        const serverErrors = data && data.errors ? data.errors : {};
                        let firstInvalid = null;

                        Object.keys(fieldRules).forEach(function (name) {
                            const messages = serverErrors[name];
                            const message = Array.isArray(messages) && messages.length > 0 ? messages[0] : null;
                            setFieldError(name, message);
                            if (message && !firstInvalid) {
                                firstInvalid = form.querySelector('[name="' + name + '"]');
                            }
                        });

                        if (serverErrors.profile && serverErrors.profile.length > 0) {
                            setBanner(errorBanner, serverErrors.profile[0]);
                        } else if (!firstInvalid) {
                            setBanner(errorBanner, 'Periksa kembali isian formulir profil perusahaan Anda.');
                        }

                        if (firstInvalid) {
                            firstInvalid.focus();
                        }
                        return;
                    }

                    if (response.status === 401 || response.status === 419) {
                        setBanner(errorBanner, 'Sesi Anda telah berakhir. Silakan muat ulang halaman dan masuk kembali.');
                        errorBanner.focus();
                        return;
                    }

                    if (response.status === 403) {
                        setBanner(errorBanner, 'Anda tidak memiliki izin untuk memperbarui profil perusahaan.');
                        errorBanner.focus();
                        return;
                    }

                    if (!response.ok) {
                        setBanner(errorBanner, 'Profil perusahaan gagal disimpan karena gangguan server. Data Anda tetap tersimpan di formulir, silakan coba lagi.');
                        errorBanner.focus();
                        return;
                    }

                    const html = await response.text();
                    const parsed = new window.DOMParser().parseFromString(html, 'text/html');
                    const serverErrorEl = parsed.getElementById('company-profile-error');
                    const serverStatusEl = parsed.getElementById('company-profile-status');

                    if (serverErrorEl && !serverErrorEl.hidden && serverErrorEl.textContent.trim() !== '') {
                        setBanner(errorBanner, serverErrorEl.textContent.trim());
                        errorBanner.focus();
                        return;
                    }

                    if (serverStatusEl && !serverStatusEl.hidden && serverStatusEl.textContent.trim() !== '') {
                        Object.keys(fieldRules).forEach(function (name) {
                            const currentInput = form.querySelector('[name="' + name + '"]');
                            const updatedInput = parsed.querySelector('#company-profile-form [name="' + name + '"]');
                            if (currentInput && updatedInput) {
                                currentInput.value = updatedInput.value;
                            }
                            setFieldError(name, null);
                        });
                        setBanner(statusBanner, serverStatusEl.textContent.trim());
                        statusBanner.focus();
                        return;
                    }

                    setBanner(errorBanner, 'Profil perusahaan gagal diproses. Silakan coba lagi.');
                    errorBanner.focus();
                } catch {
                    setBanner(errorBanner, 'Gagal terhubung ke server. Periksa koneksi internet Anda lalu coba lagi. Data yang Anda isi tetap tersimpan di formulir.');
                    errorBanner.focus();
                } finally {
                    setLoadingState(false);
                }
            });
        })();
    </script>
    @endif
</body>
</html>
