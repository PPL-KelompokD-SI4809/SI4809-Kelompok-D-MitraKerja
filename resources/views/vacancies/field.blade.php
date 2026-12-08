@php
    $value = old($name);
    $value = is_string($value) ? $value : '';
    $invalid = $errors->has($name);
    $multiline = $multiline ?? false;
    $controlClass = 'w-full rounded-xl border bg-white px-4 py-3 text-sm outline-none placeholder:text-slate-500 focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100';
    $controlClass .= $invalid ? ' border-red-500' : ' border-slate-300';
@endphp

<div class="min-w-0">
    <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">
        {{ $label }} <span class="text-red-700" aria-hidden="true">*</span>
    </label>

    @if (isset($options))
        <select id="{{ $name }}" name="{{ $name }}" class="{{ $controlClass }}" required
                @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
            <option value="">{{ $placeholder }}</option>
            @foreach ($options as $key => $option)
                <option value="{{ $key }}" @selected($value === $key)>{{ $option }}</option>
            @endforeach
        </select>
    @elseif ($multiline)
        <textarea id="{{ $name }}" name="{{ $name }}" rows="3" maxlength="{{ $limit }}" class="{{ $controlClass }} resize-y"
                  placeholder="{{ $placeholder }}" required @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>{{ $value }}</textarea>
    @else
        <input id="{{ $name }}" name="{{ $name }}" type="text" value="{{ $value }}" maxlength="{{ $limit }}" class="{{ $controlClass }}"
               placeholder="{{ $placeholder }}" required @if ($invalid) aria-invalid="true" aria-describedby="{{ $name }}-error" @endif>
    @endif

    @error($name)
        <p id="{{ $name }}-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>
    @enderror
</div>
