@php
    $location = $details?->residence_details ?? [];
    $fields = [
        'province' => ['Provinsi', 'Jawa Barat', 100, 'off'],
        'city' => ['Kabupaten/Kota', 'Kabupaten Bandung', 100, 'off'],
        'district' => ['Kecamatan (opsional)', 'Rancaekek', 100, 'off'],
        'postal_code' => ['Kode pos (opsional)', '40394', 5, 'postal-code'],
    ];
@endphp

<fieldset class="border-t border-blue-100 pt-4" aria-describedby="residence-help"
          data-residence-regions="{{ route('jobseeker.profile.regions', absolute: false) }}">
    <legend class="pr-2 font-bold">Domisili <span class="ml-1 text-sm font-normal text-slate-600">Indonesia</span></legend>
    <p id="residence-help" class="text-sm text-slate-600">Pilih provinsi, lalu kabupaten/kota dan kecamatan. Anda juga bisa mengetik nama wilayah secara manual.</p>
    @if ($location === [] && filled($details?->residence))
        <p class="mt-2 rounded-lg bg-blue-50 px-3 py-2 text-sm text-slate-700">Domisili tersimpan: {{ $details->residence }}. Isi kolom di bawah untuk memperbaruinya.</p>
    @endif
    @error('residence_details')
        <p class="mt-2 text-sm text-red-700" role="alert" tabindex="-1">{{ $message }}</p>
    @enderror

    <div class="mt-4 grid gap-4 sm:grid-cols-2 sm:gap-5">
        @foreach ($fields as $key => [$label, $placeholder, $limit, $autocomplete])
            @include('profile.career-input', [
                'field' => 'residence_details.'.$key,
                'inputName' => 'residence_details['.$key.']',
                'label' => $label,
                'value' => $location[$key] ?? '',
                'limit' => $limit,
                'placeholder' => $placeholder,
                'markRequired' => in_array($key, ['province', 'city'], true),
                'inputMode' => $key === 'postal_code' ? 'numeric' : null,
                'autocomplete' => $autocomplete,
                'regionPicker' => $key !== 'postal_code',
            ])
        @endforeach
    </div>
    <p class="mt-2 text-sm text-slate-600 empty:mt-0" data-region-status role="status"></p>
</fieldset>
