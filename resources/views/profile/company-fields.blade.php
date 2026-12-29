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
            'hint' => ($dashboardEditor ?? false) ? 'Contoh 081234567890 atau +6281234567890.' : 'Format Indonesia: diawali 08 atau +62 (9–15 digit).',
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
    $fieldErrors = $errors->getBag($fieldErrorBag ?? 'default');
    $useOld = $errors->companyContact->any() ? isset($fieldErrorBag) : ! isset($fieldErrorBag);
@endphp

<div @class(['grid gap-5', 'sm:grid-cols-2' => ! isset($fieldNames)])>
    @foreach ($fieldNames ?? array_keys($fields) as $name)
        @php
            $field = $fields[$name];
            $required = $field['required'] || in_array($name, $requiredFields ?? [], true);
            $id = ($fieldPrefix ?? '').$name;
            $value = $useOld ? old($name, $profile?->{$name}) : $profile?->{$name};
            $value = is_string($value) ? $value : '';
            $invalid = $fieldErrors->has($name);
            $class = $inputClass.($invalid ? ' border-red-500' : ' border-slate-300');
            $describedBy = collect([
                $field['hint'] ? $id.'-hint' : null,
                $invalid ? $id.'-error' : null,
            ])->filter()->implode(' ');
        @endphp
        <div data-field-wrapper="{{ $name }}" @class(['min-w-0', 'sm:col-span-2' => ! isset($fieldNames) && in_array($field['type'], ['textarea', 'url'], true)])>
            <label for="{{ $id }}" class="mb-2 block text-sm font-semibold">
                {{ $field['label'] }}
                @if ($required)
                    <span class="text-red-600" aria-hidden="true">*</span>
                    <span @class(['sr-only' => $dashboardEditor ?? false, 'font-normal text-slate-600' => ! ($dashboardEditor ?? false)])>(wajib diisi)</span>
                @else
                    <span class="font-normal text-slate-600">(opsional)</span>
                @endif
            </label>

            @if ($field['type'] === 'textarea')
                <textarea id="{{ $id }}"
                          name="{{ $name }}"
                          rows="3"
                          maxlength="{{ $field['maxLength'] }}"
                          placeholder="{{ $field['placeholder'] }}"
                          class="{{ $class }} resize-y"
                          @if ($field['autocomplete']) autocomplete="{{ $field['autocomplete'] }}" @endif
                          @if ($required) required aria-required="true" @endif
                          @if ($invalid) aria-invalid="true" @endif
                          @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>{{ $value }}</textarea>
            @else
                <input id="{{ $id }}"
                       name="{{ $name }}"
                       type="{{ $field['type'] }}"
                       value="{{ $value }}"
                       maxlength="{{ $field['maxLength'] }}"
                       placeholder="{{ $field['placeholder'] }}"
                       class="{{ $class }}"
                       @if ($field['autocomplete']) autocomplete="{{ $field['autocomplete'] }}" @endif
                       @if ($required) required aria-required="true" @endif
                       @if ($invalid) aria-invalid="true" @endif
                       @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif>
            @endif

            @if ($field['hint'])
                <p id="{{ $id }}-hint" class="mt-1.5 text-xs text-slate-600">{{ $field['hint'] }}</p>
            @endif

            @if ($invalid)
                <p id="{{ $id }}-error" class="mt-2 text-sm text-red-700" role="alert">{{ $fieldErrors->first($name) }}</p>
            @endif
        </div>
    @endforeach
</div>
