<div class="min-w-0" data-profile-image-editor>
    @php
        $initials = Illuminate\Support\Str::of($user->name)->squish()->explode(' ')
            ->take(2)->map(fn ($part) => Illuminate\Support\Str::substr($part, 0, 1))->implode('');
        $avatarClass = 'relative inline-flex size-20 shrink-0 items-center justify-center rounded-full border-4 border-white bg-blue-100 text-2xl font-bold uppercase text-[#0059D4] shadow-sm sm:size-24';
    @endphp
    @if ($photoAvailable)
        <button type="button" data-image-open aria-label="Ubah foto profil" aria-haspopup="dialog"
                aria-controls="profile-photo-dialog"
                class="{{ $avatarClass }} group cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0059D4]">
            @include('profile.avatar-image')
            <span class="absolute right-0 bottom-0 grid size-8 place-items-center rounded-full border-2 border-white bg-[#0059D4] text-white transition-colors group-hover:bg-[#0049B5]" aria-hidden="true">
                @include('dashboard.profile-icon', ['icon' => 'edit'])
            </span>
        </button>
    @else
        <span class="{{ $avatarClass }}" aria-hidden="true">@include('profile.avatar-image')</span>
    @endif

    @if (session('profile_photo_status'))
        <p role="status" class="mt-2 text-xs font-medium text-emerald-800">{{ session('profile_photo_status') }}</p>
    @endif

    @if ($photoAvailable)
        <dialog id="profile-photo-dialog" data-image-dialog
                @if ($errors->photo->any()) data-image-invalid @endif
                aria-labelledby="profile-photo-title"
                class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl border border-blue-100 bg-white p-0 text-[#0B1A30] shadow-xl backdrop:bg-slate-950/55">
            <form method="POST" action="{{ route('jobseeker.profile.photo.store') }}" enctype="multipart/form-data" class="space-y-5 p-5 sm:p-7">
                @csrf
                <input type="hidden" name="from" value="{{ $photoFrom }}">
                <div>
                    <h2 id="profile-photo-title" class="text-xl font-bold tracking-tight">Ubah Foto Profil</h2>
                    <p id="photo-help" class="mt-1 text-sm text-slate-600">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                </div>
                <div class="space-y-3">
                    <img data-image-preview alt="Pratinjau foto profil" hidden class="mx-auto size-20 rounded-full border border-blue-100 object-cover">
                    <label for="profile-photo-file" class="block text-sm font-semibold">Pilih foto <span class="text-red-600" aria-hidden="true">*</span></label>
                    <input id="profile-photo-file" type="file" name="photo" accept="image/jpeg,image/png,image/webp" required
                           aria-describedby="photo-help{{ $errors->photo->has('photo') ? ' photo-error' : '' }}"
                           @if ($errors->photo->has('photo')) aria-invalid="true" @endif
                           class="block w-full rounded-xl border border-slate-200 p-2 text-sm file:mr-3 file:cursor-pointer file:rounded-lg file:bg-blue-50 file:px-3 file:py-2 file:font-semibold file:text-[#0059D4]">
                    @error('photo', 'photo')
                        <p id="photo-error" role="alert" class="text-sm text-red-700">{{ $message }}</p>
                    @enderror
                </div>
                <div class="flex justify-end gap-2">
                    <button type="button" data-image-close class="cursor-pointer rounded-xl border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="cursor-pointer rounded-xl bg-[#0059D4] px-4 py-2.5 text-sm font-semibold text-white hover:bg-[#0049B5]">Simpan Foto</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
