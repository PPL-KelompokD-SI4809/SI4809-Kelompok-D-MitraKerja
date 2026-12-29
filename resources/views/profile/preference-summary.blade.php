@php
    $preferenceFields = array_filter([
        'position' => ['Posisi yang diminati', $preferences['position'] ?? null],
        'location' => ['Kota tujuan', $preferences['location'] ?? null],
        'employment_types' => ['Tipe pekerjaan', $preferences['employment_types'] ?? []],
        'work_arrangements' => ['Sistem kerja', $preferences['work_arrangements'] ?? []],
    ], fn ($field) => filled($field[1]));
@endphp

<dl class="divide-y divide-[#E4EDF9]">
    @foreach ($preferenceFields as $key => [$label, $value])
        <x-profile-summary-row :label="$label" :data-preference-value="$key">
            {{ is_array($value) ? implode(', ', $value) : $value }}
        </x-profile-summary-row>
    @endforeach
</dl>
