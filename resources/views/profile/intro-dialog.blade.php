@php
    $contact = $details?->contact_details ?? [];
    $editableContact = $contactAvailable ?? false;
    $openContact = $editableContact && ($errors->contact->any() || (! $errors->any() && ($profilePanel ?? null) === 'contact'));
    $openIntro = $errors->getBag('default')->any() || $errors->about->any() || (! $errors->any() && ($profilePanel ?? null) === 'intro');
    $dialogForm = 'grid min-h-0 max-h-[min(80vh,48rem)] grid-rows-[auto_minmax(0,1fr)_auto]';
    $dialogBody = 'space-y-5 overflow-y-auto overscroll-contain px-6 py-5 sm:px-8';
    $dialogFooter = 'flex flex-wrap items-center justify-end gap-3 border-t border-blue-100 bg-[#F8FBFF] px-6 py-4 sm:px-8';
    $secondaryButton = 'min-h-11 cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#0059D4]';
    $primaryButton = 'min-h-11 cursor-pointer rounded-xl bg-[#0059D4] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]';
@endphp

<dialog id="profile-intro-dialog" data-profile-intro-dialog aria-labelledby="profile-intro-title"
        @if ($openContact) data-open-panel="contact" @elseif ($openIntro) data-open-panel="intro" @endif
        class="fixed inset-0 m-auto w-[calc(100%-2rem)] max-w-3xl overflow-hidden rounded-2xl border border-blue-100 bg-white p-0 text-[#0B1A30] shadow-2xl backdrop:bg-slate-950/55">
    <form method="POST" action="{{ route('jobseeker.profile.update') }}" data-intro-panel="intro" class="{{ $dialogForm }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="profile_editor" value="dashboard-intro">
        @if ($fromHome ?? false)<input type="hidden" name="profile_origin" value="home">@endif
        <header class="flex items-center justify-between gap-3 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4 sm:px-8">
            <h2 id="profile-intro-title" class="text-xl font-bold tracking-tight" tabindex="-1">Edit Profil</h2>
            <button type="button" data-intro-close aria-label="Tutup Edit Profil" class="grid size-10 cursor-pointer place-items-center rounded-xl text-2xl text-slate-600 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]">×</button>
        </header>
        <div class="{{ $dialogBody }}">
            @include('profile.intro-fields', ['showAccountEmail' => ! $editableContact])

            @if ($careerAvailable)
                @include('profile.about-input', ['errorBag' => $errors->about->any() ? 'about' : 'default', 'aboutValue' => old('about', $details?->about)])
            @endif

            @if ($editableContact)
                <div class="border-t border-blue-100 pt-4">
                    <h3 class="font-bold">Informasi Kontak</h3>
                    <p id="intro-contact-help" class="mt-1 text-sm text-slate-600">Lihat email akun dan ubah nomor telepon, alamat, atau tautan portofolio Anda.</p>
                    <button type="button" data-intro-target="contact" aria-describedby="intro-contact-help" class="mt-3 inline-flex min-h-11 cursor-pointer items-center gap-2 rounded-xl border border-blue-200 px-4 py-2 text-sm font-semibold text-[#0059D4] hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                        @include('dashboard.profile-icon', ['icon' => 'edit']) Edit Info Kontak
                    </button>
                </div>
            @endif
        </div>
        <footer class="{{ $dialogFooter }}">
            <button type="button" data-intro-close class="{{ $secondaryButton }}">Batal</button>
            <button type="submit" class="{{ $primaryButton }}">Simpan Profil</button>
        </footer>
    </form>

    @if ($editableContact)
        <form method="POST" action="{{ route('jobseeker.profile.contact') }}" data-intro-panel="contact" hidden class="{{ $dialogForm }}">
            @csrf
            @method('PATCH')
            @if ($fromHome ?? false)<input type="hidden" name="profile_origin" value="home">@endif
            <header class="flex items-center justify-between gap-3 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4 sm:px-8">
                <h2 id="profile-contact-title" class="text-xl font-bold tracking-tight" tabindex="-1">Edit Info Kontak</h2>
                <button type="button" data-intro-close aria-label="Tutup Info Kontak" class="grid size-10 cursor-pointer place-items-center rounded-xl text-2xl text-slate-600 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]">×</button>
            </header>
            <div class="{{ $dialogBody }}">
                <div class="rounded-xl bg-blue-50 px-4 py-3 text-sm leading-relaxed text-slate-700">
                    <p class="font-semibold">Hanya terlihat oleh Anda</p>
                    <p class="mt-0.5">Informasi ini tersimpan di akun dan tidak tampil di kartu profil.</p>
                </div>
                <dl>
                    <dt class="mb-1 text-sm font-semibold">Email akun</dt>
                    <dd class="text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $user->email }}</dd>
                </dl>
                @include('profile.career-input', ['bag' => 'contact', 'field' => 'contact_website', 'label' => 'Tautan portofolio', 'value' => $contact['contact_website'] ?? '', 'limit' => 255, 'placeholder' => 'https://portofolio.example', 'inputType' => 'url'])
                <div class="grid gap-4 sm:grid-cols-2">
                    @include('profile.career-input', ['bag' => 'contact', 'field' => 'contact_phone', 'label' => 'Nomor telepon', 'value' => $contact['contact_phone'] ?? '', 'limit' => 25, 'placeholder' => '08xxxxxxxxxx', 'inputType' => 'tel'])
                    <div>
                        <label for="contact-phone-type" class="mb-2 block text-sm font-semibold">Jenis nomor</label>
                        <select id="contact-phone-type" name="contact_phone_type" @error('contact_phone_type', 'contact') aria-invalid="true" aria-describedby="contact-phone-type-error" @enderror
                                class="w-full rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm outline-none focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">
                            <option value="">Pilih jenis</option>
                            @foreach (\App\Models\JobSeekerProfileDetail::PHONE_TYPES as $type)
                                <option value="{{ $type }}" @selected(old('contact_phone_type', $contact['contact_phone_type'] ?? null) === $type)>{{ $type }}</option>
                            @endforeach
                        </select>
                        @error('contact_phone_type', 'contact')
                            <p id="contact-phone-type-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                </div>
                <div>
                    <label for="contact-address" class="mb-2 block text-sm font-semibold">Alamat (opsional)</label>
                    @php($address = old('contact_address', $contact['contact_address'] ?? ''))
                    <textarea id="contact-address" name="contact_address" rows="3" maxlength="220" autocomplete="street-address"
                              @error('contact_address', 'contact') aria-invalid="true" aria-describedby="contact-address-error" @enderror
                              class="w-full resize-y rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">{{ is_string($address) ? $address : '' }}</textarea>
                    @error('contact_address', 'contact')
                        <p id="contact-address-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
                    @enderror
                </div>
            </div>
            <footer class="{{ $dialogFooter }}">
                <button type="button" data-intro-back class="{{ $secondaryButton }}">Kembali</button>
                <button type="submit" class="{{ $primaryButton }}">Simpan Info Kontak</button>
            </footer>
        </form>
    @endif
</dialog>
