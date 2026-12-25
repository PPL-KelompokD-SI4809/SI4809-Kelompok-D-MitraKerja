@php
    $preferences = $details?->job_preferences ?? [];
    $choices = [
        'employment_types' => ['Tipe pekerjaan', App\Enums\EmploymentType::values()],
        'work_arrangements' => ['Sistem kerja', App\Enums\WorkArrangement::values()],
    ];
    $preferenceBag = $errors->getBag('preferences');
@endphp

<div class="grid gap-4 sm:grid-cols-2">
    @include('profile.career-input', ['bag' => 'preferences', 'field' => 'position', 'label' => 'Posisi yang diminati', 'value' => $preferences['position'] ?? '', 'limit' => 120, 'placeholder' => 'Contoh Data Analyst'])
    @include('profile.career-input', ['bag' => 'preferences', 'field' => 'location', 'label' => 'Kota tujuan', 'value' => $preferences['location'] ?? '', 'limit' => 100, 'placeholder' => 'Contoh Bandung'])
</div>
@foreach ($choices as $field => [$label, $options])
    @php
        $selected = $preferenceBag->any() ? (array) old($field, []) : ($preferences[$field] ?? []);
        $error = $preferenceBag->first($field) ?: $preferenceBag->first($field.'.*');
    @endphp
    <fieldset @if ($error) tabindex="-1" aria-invalid="true" aria-describedby="{{ $field }}-error" @endif>
        <legend class="mb-2 text-sm font-semibold">{{ $label }}</legend>
        <div class="flex flex-wrap gap-2">
            @foreach ($options as $option)
                <label class="inline-flex min-h-10 cursor-pointer items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 text-sm text-slate-700 hover:bg-slate-50 has-checked:border-blue-200 has-checked:bg-blue-50 has-checked:text-[#0049B5]">
                    <input type="checkbox" name="{{ $field }}[]" value="{{ $option }}" @checked(in_array($option, $selected, true))
                           @if ($trackSavedValue ?? false) data-section-default="{{ in_array($option, $preferences[$field] ?? [], true) ? 'checked' : '' }}" @endif
                           class="size-4 accent-[#0059D4] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">
                    {{ $option }}
                </label>
            @endforeach
        </div>
        @if ($error)
            <p id="{{ $field }}-error" class="mt-2 text-sm text-red-700" role="alert">{{ $error }}</p>
        @endif
    </fieldset>
@endforeach
