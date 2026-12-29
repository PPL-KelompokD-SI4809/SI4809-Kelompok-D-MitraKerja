<div class="form-select-ui {{ $width ?? 'min-w-40' }}">
    <label for="filter-{{ $name }}" class="mb-1.5 block text-sm font-semibold">{{ $label }}</label>
    <div class="vacancy-select-wrap" data-filter-select>
        <select id="filter-{{ $name }}" name="{{ $name }}" class="vacancy-select min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm text-slate-800 focus-visible:outline-2 focus-visible:outline-[#0059D4]">
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) $key === ($activeFilters[$name] ?? ''))>{{ $text }}</option>
            @endforeach
        </select>
        <svg class="vacancy-select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
    </div>
</div>
