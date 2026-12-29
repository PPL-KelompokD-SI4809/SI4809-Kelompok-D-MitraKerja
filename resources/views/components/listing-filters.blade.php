@props(['action', 'label', 'active' => false])

<form method="GET" action="{{ $action }}" aria-label="{{ $label }}"
      class="listing-filters mb-5 flex flex-wrap items-end gap-3 rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:px-7">
    {{ $slot }}
    <button type="submit" class="min-h-11 cursor-pointer rounded-lg bg-[#0059D4] px-4 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">Terapkan filter</button>
    @if ($active)
        <a href="{{ $action }}" class="inline-flex min-h-11 items-center rounded-lg px-3 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-[#0059D4]">Reset filter</a>
    @endif
</form>
