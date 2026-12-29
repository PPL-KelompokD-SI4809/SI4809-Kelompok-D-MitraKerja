@php
    $failedSection = old('profile_editor') === 'dashboard-sections'
        ? collect(array_keys($profileSections))->first(fn ($key) => $errors->getBag($key)->any())
        : collect(['preferences', 'cv'])->first(fn ($key) => isset($profileSections[$key]) && $errors->getBag($key)->any());
    $requestedPanel = $profilePanel ?? null;
    $openPanel = $failedSection ?? (! $errors->any()
        && in_array($requestedPanel, ['choose', ...array_keys(array_diff_key($profileSections, $sections))], true)
        ? $requestedPanel : null);
    $layout = 'grid min-h-0 max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)_auto]';
    $header = 'flex items-center justify-between gap-4 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4';
    $closeButton = 'grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-2xl text-slate-600 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]';
    $secondaryButton = 'min-h-11 cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#0059D4]';
    $supporting = array_intersect_key($profileSections, array_flip(['certifications', 'projects', 'languages', 'activities']));
    $primary = array_diff_key($profileSections, $supporting, ['cv' => true]);
@endphp

<dialog id="profile-sections-dialog" data-profile-sections-dialog aria-labelledby="profile-section-choose-title"
        @if ($openPanel) data-open-panel="{{ $openPanel }}" @endif
        class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-4xl overflow-hidden rounded-2xl border border-blue-100 bg-white p-0 text-[#0B1A30] shadow-2xl backdrop:bg-slate-950/55">
    <div data-section-panel="choose" class="{{ $layout }}">
        <header class="{{ $header }}">
            <div>
                <h2 id="profile-section-choose-title" class="text-xl font-bold tracking-tight" tabindex="-1">Tambah Bagian Profil</h2>
                <p class="mt-1 text-sm text-slate-600">Pilih bagian yang ingin Anda lengkapi.</p>
            </div>
            <button type="button" data-section-close aria-label="Tutup tambah bagian profil" class="{{ $closeButton }}">×</button>
        </header>
        <div class="profile-section-content grid gap-4 overflow-y-auto overscroll-contain px-6 py-5 lg:grid-cols-2 lg:items-start" data-section-scroll>
            <section aria-labelledby="profile-primary-heading" class="min-w-0 rounded-xl border border-blue-100 bg-white p-1">
                <h3 id="profile-primary-heading" class="border-b border-blue-100 px-3 py-2.5 text-sm font-bold">Informasi Utama</h3>
                <div class="divide-y divide-slate-100">
                    @foreach ($primary as $key => [$title, $description, $icon, $filled])
                        @include('profile.section-option')
                    @endforeach
                </div>
            </section>
            @if ($supporting !== [])
                <details class="profile-supporting group/supporting min-w-0 rounded-xl border border-blue-100 bg-[#F8FBFF]" data-section-supporting open>
                    <summary class="flex cursor-pointer list-none items-center justify-between gap-3 rounded-xl px-3.5 py-3 text-sm font-bold text-[#0B1A30] transition-colors hover:bg-blue-50 active:bg-blue-100 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-[#0059D4] [&::-webkit-details-marker]:hidden">
                        Pendukung Profil
                        <span class="grid size-7 shrink-0 place-items-center rounded-full bg-[#E5EFFF] text-[#0059D4] transition-transform duration-200 motion-reduce:transition-none group-open/supporting:rotate-180" aria-hidden="true">
                            @include('dashboard.profile-icon', ['icon' => 'chevron-down'])
                        </span>
                    </summary>
                    <div class="divide-y divide-slate-100 rounded-b-xl border-t border-blue-100 bg-white px-1 pb-1">
                        @foreach ($supporting as $key => [$title, $description, $icon, $filled])
                            @include('profile.section-option')
                        @endforeach
                    </div>
                </details>
            @endif
            <section aria-labelledby="profile-documents-heading" class="rounded-xl border border-blue-100 bg-white p-1 lg:col-span-full">
                <h3 id="profile-documents-heading" class="border-b border-blue-100 px-3 py-2.5 text-sm font-bold">Dokumen Lamaran</h3>
                @foreach (array_intersect_key($profileSections, ['cv' => true]) as $key => [$title, $description, $icon, $filled])
                    @include('profile.section-option')
                @endforeach
            </section>
        </div>
    </div>

    @foreach ($profileSections as $key => [$title, $description, $icon, $filled])
        @php
            $listSection = isset($sections[$key]);
            $action = match ($key) {
                'cv' => route('jobseeker.profile.cv.upload'),
                'preferences' => route('jobseeker.profile.preferences'),
                default => route('jobseeker.profile.section', $key),
            };
            $formTitle = ($filled && ! $listSection ? 'Ubah ' : 'Tambah ').$title;
            $bag = $failedSection === $key ? $errors->getBag($key) : new Illuminate\Support\MessageBag;
        @endphp
        <form method="POST" action="{{ $action }}" data-section-panel="{{ $key }}" class="{{ $layout }}" hidden
              @if ($key === 'cv') enctype="multipart/form-data" @endif @if ($failedSection === $key) data-section-unsaved @endif>
            @csrf
            @unless ($key === 'cv') @method('PATCH') @endunless
            <input type="hidden" name="profile_editor" value="dashboard-sections">
            @if ($fromHome ?? false)<input type="hidden" name="profile_origin" value="home">@endif
            <header class="{{ $header }}">
                <h2 id="profile-section-{{ $key }}-title" class="text-xl font-bold tracking-tight" tabindex="-1">{{ $formTitle }}</h2>
                <button type="button" data-section-close aria-label="Tutup {{ $formTitle }}" class="{{ $closeButton }}">×</button>
            </header>
            <div class="profile-section-content min-w-0 space-y-4 overflow-y-auto overscroll-contain px-6 py-5" data-section-scroll>
                @if ($key === 'preferences')
                    @error('section', 'preferences')
                        <p class="text-sm text-red-700" role="alert" tabindex="-1">{{ $message }}</p>
                    @enderror
                    @include('profile.preference-fields', ['trackSavedValue' => $failedSection === 'preferences'])
                @elseif ($key === 'cv')
                    @unless ($hasCv)
                        <p class="text-sm text-slate-600">Belum ada CV yang diunggah.</p>
                    @endunless
                    @include('profile.cv-fields')
                    @if ($hasCv)
                        <div class="flex flex-wrap gap-x-4 gap-y-2 text-sm font-semibold text-[#0059D4]">
                            <a href="{{ route('jobseeker.profile.cv.preview') }}" target="_blank" rel="noopener" class="link-hover">
                                Lihat CV <span class="sr-only">(buka di tab baru)</span>
                            </a>
                            <a href="{{ route('jobseeker.profile.cv.download') }}" download class="link-hover">Unduh CV</a>
                            <button type="submit" form="profile-cv-delete" class="cursor-pointer text-red-700 link-hover link-hover-danger">Hapus CV</button>
                        </div>
                    @endif
                @else
                    @if ($bag->has('items'))
                        <p class="text-sm text-red-700" role="alert" tabindex="-1">{{ $bag->first('items') }}</p>
                    @endif
                    @include('profile.detail-fields', [
                        'fields' => $sections[$key][1],
                        'entryIndex' => 0,
                        'entry' => $failedSection === $key ? old('items.0', []) : [],
                        'addingOne' => true,
                    ])
                @endif
            </div>
            <footer class="flex flex-wrap items-center justify-between gap-2 border-t border-blue-100 bg-[#F8FBFF] px-6 py-4">
                <button type="button" data-section-back class="{{ $secondaryButton }}">Kembali ke pilihan</button>
                <button type="submit" class="min-h-11 cursor-pointer rounded-xl bg-[#0059D4] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">
                    {{ $key === 'cv' ? ($hasCv ? 'Ganti CV' : 'Unggah CV') : 'Simpan '.$title }}
                </button>
            </footer>
        </form>
    @endforeach
    @if ($hasCv)
        <form id="profile-cv-delete" method="POST" action="{{ route('jobseeker.profile.cv.delete') }}" hidden
              data-confirm-message="Hapus CV yang tersimpan? Anda bisa mengunggah CV baru setelahnya."
              data-confirm-title="Hapus CV?" data-confirm-label="Hapus CV">
            @csrf
            @method('DELETE')
            @if ($fromHome ?? false)<input type="hidden" name="profile_origin" value="home">@endif
        </form>
    @endif
</dialog>
