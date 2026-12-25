<div class="grid gap-4 sm:grid-cols-2 sm:gap-5">
    @php
        $name = old('name', $user->name);
    @endphp
    <div>
        <label for="name" class="mb-2 block text-sm font-semibold">Nama lengkap <span class="text-red-600" aria-hidden="true">*</span></label>
        <input id="name" name="name" type="text" autocomplete="name" required maxlength="255"
               value="{{ is_string($name) ? $name : '' }}"
               @if ($errors->has('name')) aria-invalid="true" aria-describedby="name-error" @endif
               @class([
                   'w-full rounded-xl border px-4 py-3 text-sm outline-none focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100',
                   'border-red-500' => $errors->has('name'),
                   'border-slate-200' => ! $errors->has('name'),
               ])>
        @error('name')
            <p id="name-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
        @enderror
    </div>

    @if ($showAccountEmail ?? false)
        <dl class="min-w-0">
            <dt class="mb-2 text-sm font-semibold">Email akun</dt>
            <dd class="rounded-xl border border-slate-100 bg-slate-50 px-4 py-3 text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $user->email }}</dd>
            <dd class="mt-1.5 text-xs text-slate-600">Email akun tidak dapat diubah dari halaman ini.</dd>
        </dl>
    @endif

    @if ($careerAvailable)
        @include('profile.career-input', ['field' => 'headline', 'label' => 'Judul profesional', 'value' => $details?->headline, 'limit' => 120, 'placeholder' => 'Contoh Fresh graduate Sistem Informasi'])
        @unless ($residenceDetailsAvailable)
            @include('profile.career-input', ['field' => 'residence', 'label' => 'Domisili', 'value' => $details?->residence, 'limit' => 100, 'placeholder' => 'Contoh Bandung'])
        @endunless
    @endif

    @if ($pronounsAvailable)
        @php
            $savedPronouns = $details?->pronouns;
            $pronounOptions = \App\Models\JobSeekerProfileDetail::PRONOUN_OPTIONS;
            if (filled($savedPronouns) && ! in_array($savedPronouns, $pronounOptions, true)) {
                $pronounOptions[] = $savedPronouns;
            }
            $selectedPronouns = old('pronouns', $savedPronouns);
        @endphp
        <div class="form-select-ui min-w-0 sm:col-span-full">
            <label for="intro-pronouns" class="block text-sm font-semibold">Kata ganti personal (opsional)</label>
            <div class="vacancy-select-wrap" data-profile-select>
                <select id="intro-pronouns" name="pronouns"
                        @if ($errors->has('pronouns')) aria-invalid="true" aria-describedby="intro-pronouns-error" @endif
                        @class([
                            'vacancy-select mt-2 w-full rounded-lg border bg-white px-4 py-3 text-sm text-slate-900 focus:border-blue-600 focus:outline-none focus:ring-2 focus:ring-blue-200',
                            'border-red-500' => $errors->has('pronouns'),
                            'border-slate-300' => ! $errors->has('pronouns'),
                        ])>
                    <option value="">Tidak ditampilkan</option>
                    @foreach ($pronounOptions as $option)
                        <option value="{{ $option }}" @selected($selectedPronouns === $option)>{{ $option }}</option>
                    @endforeach
                </select>
                <svg class="vacancy-select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </div>
            @error('pronouns')
                <p id="intro-pronouns-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror
        </div>
    @endif
</div>

@if ($residenceDetailsAvailable)
    @include('profile.residence-fields')
@endif

@pushOnce('scripts')
    <script>
        @include('partials.enhance-select')
        document.querySelectorAll('[data-profile-select]').forEach(enhanceVacancySelect);
    </script>
@endPushOnce
