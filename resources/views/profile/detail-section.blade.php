@php
    $savedItems = $details?->{$key} ?? [];
    $bag = $errors->getBag($key);
    $showEditor = $bag->any() || request()->query('edit') === $key;
    $items = $bag->any() ? old('items', []) : $savedItems;
    $items = is_array($items) ? array_slice($items, 0, 30) : [];
    $addLabel = match ($key) {
        'education' => 'Tambah Pendidikan',
        'experience' => 'Tambah Pengalaman',
        'skills' => 'Tambah Keterampilan',
        'certifications' => 'Tambah Sertifikasi atau Pelatihan',
        'projects' => 'Tambah Proyek',
        'languages' => 'Tambah Bahasa',
        'activities' => 'Tambah Organisasi atau Kegiatan',
    };
@endphp

<section id="{{ $key }}" aria-labelledby="{{ $key }}-title" @if ($detailsAvailable) data-profile-section @endif
         class="scroll-mt-24 rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-7">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div class="flex min-w-0 items-center gap-3">
            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => $key])</span>
            <h2 id="{{ $key }}-title" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
        </div>
        @if ($detailsAvailable)
            <div class="flex flex-wrap items-center gap-2">
                @if ($savedItems !== [])
                    <button type="button" data-open-editor="edit" aria-controls="{{ $key }}-editor"
                            aria-expanded="{{ $showEditor ? 'true' : 'false' }}" aria-label="Ubah {{ $title }}"
                            class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg px-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                        @include('dashboard.profile-icon', ['icon' => 'edit']) Ubah
                    </button>
                @endif
                <button type="button" data-open-editor="add" aria-controls="{{ $key }}-editor"
                        aria-expanded="{{ $showEditor ? 'true' : 'false' }}"
                        class="inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-lg bg-blue-50 px-3 text-sm font-semibold text-[#0059D4] hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                    @include('dashboard.profile-icon', ['icon' => 'add']) {{ $addLabel }}
                </button>
            </div>
        @endif
    </div>

    @if ($detailsAvailable)
        @if (session('profile_detail_status.'.$key))
            <p class="mt-4 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800" role="status" tabindex="-1" data-profile-saved>{{ session('profile_detail_status.'.$key) }}</p>
        @endif

        <div data-profile-summary @if ($showEditor) hidden @endif class="mt-4">
            @if ($savedItems === [])
                <p class="rounded-xl border border-dashed border-blue-100 bg-[#F8FBFF] px-4 py-3.5 text-sm text-slate-600">Belum ada {{ strtolower($title) }} yang ditambahkan.</p>
            @else
                @include('profile.saved-entries')
            @endif
        </div>

        <form id="{{ $key }}-editor" method="POST" action="{{ route('jobseeker.profile.section', $key) }}"
              class="mt-4 space-y-4 border-t border-blue-100 pt-4" data-profile-list data-profile-form
              @if ($bag->any()) data-profile-unsaved @endif @unless ($showEditor) hidden @endunless>
            @csrf
            @method('PATCH')

            @error('items', $key)
                <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
            @enderror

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
            <div class="flex flex-wrap items-center gap-2">
                <button type="button" data-add-entry class="min-h-11 cursor-pointer rounded-xl border border-blue-200 px-4 py-2 text-sm font-semibold text-[#0059D4] hover:bg-blue-50 disabled:cursor-not-allowed disabled:opacity-50">Tambah Entri</button>
                <button type="button" data-cancel-editor class="min-h-11 cursor-pointer rounded-xl px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-100 sm:ml-auto">Batal</button>
                <button type="submit" class="min-h-11 w-full cursor-pointer rounded-xl bg-[#0059D4] px-4 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] sm:w-auto">Simpan {{ $title }}</button>
            </div>
            <p data-profile-change-message role="status" class="text-sm font-medium text-slate-600 empty:hidden"></p>
        </form>
    @else
        <p class="mt-3 text-sm text-slate-600">Penyimpanan bagian ini belum tersedia di lingkungan ini.</p>
    @endif
</section>
