@php
    $savedItems = $details?->{$key} ?? [];
    $bag = old('profile_editor') === 'dashboard-sections'
        ? new Illuminate\Support\MessageBag
        : $errors->getBag($key);
    $showEditor = $bag->any() || (! $errors->any() && ($profilePanel ?? null) === $key);
    $items = $bag->any() ? old('items', []) : $savedItems;
    $items = is_array($items) ? array_slice($items, 0, 30) : [];
    $entryIdPrefix = $key.'-editor';
@endphp

<dialog id="{{ $entryIdPrefix }}" data-profile-section aria-labelledby="{{ $entryIdPrefix }}-title"
        @if ($showEditor) data-open-editor-on-load @endif
        class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-[56rem] overflow-hidden rounded-2xl border border-blue-100 bg-white p-0 text-[#0B1A30] shadow-2xl backdrop:bg-slate-950/55">
    <form method="POST" action="{{ route('jobseeker.profile.section', $key) }}"
          class="grid min-h-0 max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)_auto]"
          data-profile-list @if ($bag->any()) data-profile-unsaved @endif>
        @csrf
        @method('PATCH')

        <header class="flex items-center justify-between gap-4 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4">
            <h2 id="{{ $entryIdPrefix }}-title" data-add-title="Tambah {{ $title }}" class="text-xl font-bold tracking-tight" tabindex="-1">Ubah {{ $title }}</h2>
            <button type="button" data-cancel-editor aria-label="Tutup {{ $title }}"
                    class="grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-2xl text-slate-600 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]">×</button>
        </header>

        <div class="profile-section-content min-w-0 space-y-3 overflow-y-auto overscroll-contain px-6 py-5">
            @if ($bag->has('items'))
                <p class="text-sm text-red-700" role="alert" tabindex="-1">{{ $bag->first('items') }}</p>
            @endif
            <div class="space-y-3 empty:hidden" data-entries>
                @foreach ($items as $index => $item)
                    @include('profile.detail-fields', ['entryIndex' => $index, 'entry' => $item])
                @endforeach
            </div>
            <template>
                @include('profile.detail-fields', ['entryIndex' => null, 'entry' => []])
            </template>
            @if ($bag->any())
                <template data-saved-entries>
                    @foreach ($savedItems as $index => $entry)
                        @include('profile.detail-fields', ['entryIndex' => $index, 'entry' => $entry, 'bag' => new Illuminate\Support\MessageBag])
                    @endforeach
                </template>
            @endif
        </div>

        <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-blue-100 bg-[#F8FBFF] px-6 py-4">
            <button type="button" data-add-entry class="min-h-11 cursor-pointer rounded-xl border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-[#0059D4] hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50">Tambah Entri</button>
            <div class="ml-auto flex flex-wrap items-center gap-2">
                <button type="button" data-cancel-editor class="min-h-11 cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#0059D4]">Batal</button>
                <button type="submit" class="min-h-11 cursor-pointer rounded-xl bg-[#0059D4] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-[#0059D4]">Simpan {{ $title }}</button>
            </div>
        </footer>
    </form>
</dialog>
