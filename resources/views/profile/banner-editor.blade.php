@php($bannerRoute = $user->isEmployer() ? 'employer.profile.banner.' : 'jobseeker.profile.banner.')
<div data-profile-image-editor class="relative h-[clamp(8.5rem,18vw,13.5rem)] overflow-hidden bg-linear-to-r from-[#0756D6] to-[#2878EA]">
    <div class="absolute inset-0" aria-hidden="true">
        <span class="absolute -top-72 -left-30 size-110 rounded-full bg-[#246EFF]/50"></span>
        <span class="absolute -top-57 right-[9%] size-96 rounded-full bg-[#9CCAFF]/20"></span>
        <span class="absolute -right-16 -bottom-40 size-72 rounded-full bg-[#0B419A]/35"></span>
    </div>
    @if ($user->profile_banner_path)
        <img src="{{ route($bannerRoute.'show') }}" alt="" data-profile-banner class="absolute inset-0 size-full object-cover">
    @endif

    @if ($bannerAvailable)
        <button type="button" data-image-open aria-haspopup="dialog" aria-controls="profile-banner-dialog"
                class="absolute top-3 right-3 inline-flex min-h-10 cursor-pointer items-center gap-1.5 rounded-xl bg-white px-3 text-sm font-semibold text-[#0059D4] shadow-sm hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white sm:top-4 sm:right-4">
            @include('dashboard.profile-icon', ['icon' => 'edit'])
            {{ $user->profile_banner_path ? 'Ubah Banner' : 'Tambah Banner' }}
        </button>

        <dialog id="profile-banner-dialog" data-image-dialog @if ($errors->banner->any()) data-image-invalid @endif
                aria-labelledby="profile-banner-title"
                class="fixed inset-0 m-auto max-h-[calc(100%-2rem)] w-[calc(100%-2rem)] max-w-lg overflow-auto rounded-2xl border border-blue-100 bg-white p-5 text-[#0B1A30] shadow-xl backdrop:bg-slate-950/55 sm:p-7">
            <h2 id="profile-banner-title" class="text-xl font-bold tracking-tight">Banner Profil</h2>
            <p id="banner-help" class="mt-1 text-sm leading-relaxed text-slate-600">Pilih gambar horizontal. Format JPG, PNG, atau WebP, maksimal 2 MB.</p>

            <div class="relative mt-4 aspect-[2.6/1] overflow-hidden rounded-xl bg-linear-to-r from-[#0756D6] to-[#2878EA] sm:aspect-[4/1]">
                <img data-image-preview alt="Pratinjau banner profil"
                     @if ($user->profile_banner_path) src="{{ route($bannerRoute.'show') }}" @else hidden @endif
                     class="absolute inset-0 size-full object-cover">
            </div>

            <form method="POST" action="{{ route($bannerRoute.'store') }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                @csrf
                <div class="space-y-2">
                    <label for="profile-banner-file" class="block text-sm font-semibold">Pilih gambar <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="profile-banner-file" name="banner" type="file" accept="image/jpeg,image/png,image/webp" required
                           aria-describedby="banner-help{{ $errors->banner->has('banner') ? ' banner-error' : '' }}"
                           @if ($errors->banner->has('banner')) aria-invalid="true" @endif
                           class="block w-full rounded-xl border border-slate-200 p-2 text-sm file:mr-3 file:cursor-pointer file:rounded-lg file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-[#0059D4]">
                    @error('banner', 'banner')
                        <p id="banner-error" role="alert" class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex flex-wrap items-center justify-end gap-2">
                    @if ($user->profile_banner_path)
                        <button type="submit" form="remove-profile-banner" class="mr-auto cursor-pointer rounded-lg px-2 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-100">Gunakan Banner Bawaan</button>
                    @endif
                    <button type="button" data-image-close class="cursor-pointer rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="cursor-pointer rounded-xl bg-[#0059D4] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0049B5]">Simpan Banner</button>
                </div>
            </form>

            @if ($user->profile_banner_path)
                <form id="remove-profile-banner" method="POST" action="{{ route($bannerRoute.'delete') }}"
                      data-confirm-title="Gunakan banner bawaan?" data-confirm-message="Banner saat ini akan diganti dengan banner bawaan."
                      data-confirm-label="Gunakan Banner Bawaan" data-confirm-danger="false">
                    @csrf
                    @method('DELETE')
                </form>
            @endif
        </dialog>
    @endif
</div>
