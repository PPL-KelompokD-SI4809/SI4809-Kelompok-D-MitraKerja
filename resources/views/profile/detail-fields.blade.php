<fieldset class="rounded-xl border border-blue-100 bg-[#F8FBFF] p-4">
    <legend class="sr-only">Entri {{ $title }}</legend>
    @if ($entryIndex !== null && $bag->has('items.'.$entryIndex))
        <p class="mb-3 text-sm text-red-700" role="alert">Format entri tidak valid.</p>
    @endif
    <div @class(['grid gap-3', 'sm:grid-cols-2' => count($fields) > 1])>
        @foreach ($fields as $field => $definition)
            @php
                $label = $definition[0];
                $type = $definition[1] ?? 'text';
                $required = ! ($definition['optional'] ?? false);
                $value = is_array($entry) ? ($entry[$field] ?? '') : '';
                $scalar = is_string($value) || is_int($value) ? (string) $value : '';
                $message = $entryIndex === null ? null : $bag->first('items.'.$entryIndex.'.'.$field);
                $idPrefix = $entryIdPrefix ?? $key;
                $errorId = $idPrefix.'-'.$entryIndex.'-'.$field.'-error';
                $name = $entryIndex === null ? null : "items[{$entryIndex}][{$field}]";
                $control = 'block min-h-[46px] w-full rounded-xl border bg-white px-3 py-2.5 text-sm focus:border-[#0062E3] focus:ring-blue-100 '.($message ? 'border-red-500' : 'border-slate-300');
                $fullWidth = ($definition['full_width'] ?? false) || in_array($type, ['textarea', 'skills'], true);
            @endphp
            <div @class(['min-w-0', 'sm:col-span-full' => $fullWidth])>
                @if ($type === 'skills')
                    @php
                        $selected = is_array($value) ? array_filter($value, 'is_string') : [];
                        $skills = collect($details?->skills ?? [])->pluck('name')->filter()->merge($selected)->unique();
                        $message ??= $entryIndex === null ? null : $bag->first('items.'.$entryIndex.'.'.$field.'.*');
                    @endphp
                    <fieldset class="min-w-0" @if ($message) aria-invalid="true" aria-describedby="{{ $errorId }}" tabindex="-1" @endif>
                        <legend class="mb-2 text-sm font-semibold">{{ $label }}</legend>
                        @if ($skills->isEmpty())
                            <p class="text-xs text-slate-600">Tambahkan entri di bagian Keterampilan untuk memilih keahlian yang dipakai di proyek ini.</p>
                        @else
                            <div class="flex flex-wrap gap-2">
                                @foreach ($skills as $skill)
                                    <label class="inline-flex min-h-9 cursor-pointer items-center gap-2 rounded-full border border-slate-200 bg-white px-3 text-sm text-slate-700 hover:bg-blue-50 has-checked:border-blue-200 has-checked:bg-blue-50 has-checked:text-[#0049B5]">
                                        <input type="checkbox" data-entry-field="{{ $field }}" value="{{ $skill }}" @checked(in_array($skill, $selected, true))
                                               @if ($addingOne ?? false) data-section-default="" @endif
                                               @if ($name) name="{{ $name }}[]" @endif class="size-4 shrink-0 accent-[#0059D4]">
                                        <span class="[overflow-wrap:anywhere]">{{ $skill }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                    </fieldset>
                @else
                    @if ($type === 'select')
                        @php
                            $selectId = $idPrefix.'-'.($entryIndex ?? 'template').'-'.$field;
                        @endphp
                        <div class="form-select-ui">
                            <label for="{{ $selectId }}" data-entry-select-label class="block text-sm font-semibold">{{ $label }} @if ($required)<span class="text-red-600" aria-hidden="true">*</span>@endif</label>
                            <div class="vacancy-select-wrap" data-entry-select>
                                <select id="{{ $selectId }}" data-entry-field="{{ $field }}" @if ($required) required aria-required="true" @endif
                                        @if ($addingOne ?? false) data-section-default="" @endif @if ($name) name="{{ $name }}" @endif
                                        @if ($message) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                                        class="{{ $control }} vacancy-select mt-2">
                                    <option value="">Pilih {{ strtolower($label) }}</option>
                                    @foreach ($definition['options'] as $code => $option)
                                        <option value="{{ $code }}" @selected($scalar === $code)>{{ $option }}</option>
                                    @endforeach
                                </select>
                                <svg class="vacancy-select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                            </div>
                        </div>
                    @else
                        <label class="block text-sm font-semibold">
                            <span class="mb-2 block">{{ $label }} @if ($required)<span class="text-red-600" aria-hidden="true">*</span>@endif</span>
                            @if ($type === 'textarea')
                                <textarea data-entry-field="{{ $field }}" rows="3" maxlength="500"
                                          @if ($addingOne ?? false) data-section-default="" @endif @if ($name) name="{{ $name }}" @endif
                                          @if ($message) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif
                                          class="{{ $control }} resize-y">{{ $scalar }}</textarea>
                            @else
                                <input type="{{ $type === 'year' ? 'number' : $type }}" data-entry-field="{{ $field }}"
                                       @if ($required) required @endif @if ($addingOne ?? false) data-section-default="" @endif
                                       @if ($name) name="{{ $name }}" @endif value="{{ $scalar }}"
                                       @if ($type === 'text') maxlength="160" @elseif ($type === 'url') maxlength="255" placeholder="https://" @endif
                                       @if ($type === 'month') min="1900-01" max="{{ now()->format('Y-m') }}" @endif
                                       @if ($type === 'year') min="1900" max="{{ now()->year }}" @endif
                                       @if ($message) aria-invalid="true" aria-describedby="{{ $errorId }}" @endif class="{{ $control }}">
                            @endif
                        </label>
                    @endif
                    @if (isset($definition['hint']))
                        <p class="mt-1.5 text-xs text-slate-600">{{ $definition['hint'] }}</p>
                    @endif
                @endif
                @if ($message)
                    <p id="{{ $errorId }}" class="mt-1 text-sm text-red-700" role="alert">{{ $message }}</p>
                @endif
            </div>
        @endforeach
    </div>
    @unless ($addingOne ?? false)
        <button type="button" data-remove-entry class="mt-3 cursor-pointer text-sm font-semibold text-red-700 link-hover link-hover-danger">Hapus entri</button>
    @endunless
</fieldset>
