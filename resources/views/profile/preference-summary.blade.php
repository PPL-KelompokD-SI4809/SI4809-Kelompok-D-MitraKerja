@php
    $preferenceFields = array_filter([
        'position' => ['Posisi yang diminati', $preferences['position'] ?? null],
        'location' => ['Kota tujuan', $preferences['location'] ?? null],
        'employment_types' => ['Tipe pekerjaan', $preferences['employment_types'] ?? []],
        'work_arrangements' => ['Sistem kerja', $preferences['work_arrangements'] ?? []],
    ], fn ($field) => filled($field[1]));
@endphp

<span @class(['grid gap-3', 'sm:grid-cols-2' => count($preferenceFields) > 1])>
    @foreach ($preferenceFields as $key => [$label, $value])
        <span data-preference-value="{{ $key }}" class="min-w-0 rounded-xl border border-[#E1EBF9] bg-[#F8FBFF] px-4 py-3 [overflow-wrap:anywhere]">
            <span class="block text-xs font-semibold text-slate-600">{{ $label }}</span>
            @if (is_array($value))
                <span class="mt-2 flex flex-wrap items-start gap-1.5">
                    @foreach ($value as $option)
                        <span class="max-w-full rounded-full bg-[#E5EFFF] px-2.5 py-1 text-xs font-semibold text-[#164B91]">{{ $option }}</span>
                    @endforeach
                </span>
            @else
                <span class="mt-1 block text-sm font-semibold text-[#0B1A30]">{{ $value }}</span>
            @endif
        </span>
    @endforeach
</span>
