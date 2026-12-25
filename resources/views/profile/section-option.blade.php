@php
    $edit = $filled && ! array_key_exists($key, $sections);
@endphp

<button type="button" data-section-open="{{ $key }}" aria-label="{{ $edit ? 'Ubah' : 'Tambah' }} {{ $title }}"
        class="group/section-option flex min-h-16 w-full cursor-pointer items-center gap-3.5 rounded-lg px-3 py-2.5 text-left transition-colors duration-200 hover:bg-[#F5F9FF] active:bg-[#EAF2FF] focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0059D4] motion-reduce:transition-none">
    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-[#EAF2FF] text-[#0059D4] transition-colors duration-200 group-hover/section-option:bg-[#E1EDFF] motion-reduce:transition-none">
        @include('dashboard.profile-icon', ['icon' => $icon])
    </span>
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-semibold text-[#0B1A30]">{{ $title }}</span>
        <span class="mt-0.5 block text-xs leading-relaxed text-slate-600">{{ $description }}</span>
    </span>
    <span class="grid size-8 shrink-0 place-items-center rounded-full text-[#0059D4] transition-colors duration-200 group-hover/section-option:bg-[#EAF2FF] group-focus-visible/section-option:bg-[#EAF2FF] motion-reduce:transition-none" aria-hidden="true">
        @include('dashboard.profile-icon', ['icon' => $edit ? 'edit' : 'add'])
    </span>
</button>
