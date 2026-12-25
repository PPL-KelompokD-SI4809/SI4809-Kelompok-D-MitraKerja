@php
    $current = old($field, $value);
    $error = $errors->getBag($bag ?? 'default')->first($field);
    $fieldId = ($bag ?? 'intro').'-'.str_replace('.', '-', $field);
    $regionPicker = $regionPicker ?? false;
@endphp
<div @class(['min-w-0', 'form-select-ui' => $regionPicker]) @if ($regionPicker) data-region-picker @endif>
    <label for="{{ $fieldId }}" id="{{ $fieldId }}-label" class="mb-2 block text-sm font-semibold">{{ $label }} @if ($markRequired ?? false)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
    <div class="relative">
        <input id="{{ $fieldId }}" name="{{ $inputName ?? $field }}" type="{{ $inputType ?? 'text' }}" maxlength="{{ $limit }}"
               @if ($trackSavedValue ?? false) data-section-default="{{ $value }}" @endif
               @if (isset($inputMode)) inputmode="{{ $inputMode }}" @endif
               @if (isset($autocomplete)) autocomplete="{{ $autocomplete }}" @endif
               value="{{ is_string($current) ? $current : '' }}" placeholder="{{ $placeholder }}"
               @if ($error) aria-invalid="true" aria-describedby="{{ $fieldId }}-error" @endif
               @class([
                   'w-full rounded-xl border px-4 py-3 text-sm outline-none placeholder:text-slate-500 focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100',
                   'border-red-500' => $error,
                   'border-slate-200' => ! $error,
                   'pr-11' => $regionPicker,
               ])>
        @if ($regionPicker)
            <button type="button" tabindex="-1" class="region-picker-toggle absolute inset-y-0 right-0 grid w-11 cursor-pointer place-items-center rounded-r-xl" data-region-toggle aria-label="Tampilkan saran {{ $label }}" hidden>
                <svg class="vacancy-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
            </button>
            <div id="{{ $fieldId }}-options" class="vacancy-menu region-picker-menu" data-region-menu popover="manual" hidden>
                <div id="{{ $fieldId }}-listbox" role="listbox" aria-labelledby="{{ $fieldId }}-label"></div>
                <p class="px-3 py-2 text-sm text-slate-600" data-region-empty role="status" hidden></p>
            </div>
            <template data-region-option>
                <div class="vacancy-option" role="option">
                    <span></span>
                    <svg class="vacancy-check" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 12 4 4 8-8"/></svg>
                </div>
            </template>
        @endif
    </div>
    @if ($error)
        <p id="{{ $fieldId }}-error" class="mt-2 text-sm text-red-700" role="alert">{{ $error }}</p>
    @endif
</div>
