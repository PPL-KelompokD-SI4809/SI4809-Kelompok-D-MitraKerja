@php
    $dialogClass = 'fixed inset-0 m-auto w-[calc(100%-2rem)] overflow-hidden rounded-2xl border border-blue-100 bg-white p-0 text-[#0B1A30] shadow-2xl backdrop:bg-slate-950/55';
    $dialogLayout = 'grid max-h-[calc(100dvh-2rem)] grid-rows-[auto_minmax(0,1fr)_auto]';
    $header = 'flex items-start justify-between gap-4 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4 sm:px-8';
    $body = 'min-w-0 overflow-y-auto overscroll-contain px-6 py-5 sm:px-8';
    $footer = 'flex flex-wrap items-center justify-end gap-3 border-t border-blue-100 bg-[#F8FBFF] px-6 py-4 sm:px-8';
    $close = 'grid size-10 shrink-0 cursor-pointer place-items-center rounded-xl text-2xl text-slate-600 transition-colors hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]';
    $secondary = 'inline-flex min-h-11 cursor-pointer items-center rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]';
    $primary = 'inline-flex min-h-11 cursor-pointer items-center rounded-xl bg-[#0059D4] px-5 py-2 text-sm font-semibold text-white transition-colors hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]';
@endphp

<dialog id="employer-profile-dialog" data-employer-dialog aria-labelledby="employer-profile-dialog-title" class="{{ $dialogClass }} max-w-3xl"
        @if (old('profile_editor') === 'dashboard-employer' && $errors->any()) data-employer-dialog-open @endif>
    <form action="{{ route('employer.profile.update') }}" method="POST" class="{{ $dialogLayout }}">
        @csrf
        @method('PATCH')
        <input type="hidden" name="profile_editor" value="dashboard-employer">
        <header class="{{ $header }}">
            <div>
                <h2 id="employer-profile-dialog-title" tabindex="-1" class="text-xl font-bold tracking-tight">{{ $company ? 'Edit Profil Perusahaan' : 'Lengkapi Profil Perusahaan' }}</h2>
                <p class="mt-1 text-sm text-slate-600">Kelola identitas dan kontak perusahaan untuk rekrutmen.</p>
            </div>
            <button type="button" data-employer-dialog-close class="{{ $close }}" aria-label="Tutup editor profil perusahaan">×</button>
        </header>
        <div class="{{ $body }}">
            @error('profile')
                <p role="alert" tabindex="-1" class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
            @enderror
            @include('profile.company-fields', ['profile' => $company, 'dashboardEditor' => true])
        </div>
        <footer class="{{ $footer }}">
            <button type="button" data-employer-dialog-close class="{{ $secondary }}">Batal</button>
            <button type="submit" class="{{ $primary }}">Simpan Profil Perusahaan</button>
        </footer>
    </form>
</dialog>

<dialog id="employer-contact-dialog" data-employer-dialog aria-labelledby="employer-contact-dialog-title" class="{{ $dialogClass }} max-w-3xl"
        @if ($errors->companyContact->any()) data-employer-dialog-open @endif>
    <form action="{{ route('employer.profile.contact') }}" method="POST" class="grid min-h-0 max-h-[min(80vh,48rem)] grid-rows-[auto_minmax(0,1fr)_auto]">
        @csrf
        @method('PATCH')
        <header class="flex items-center justify-between gap-3 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4 sm:px-8">
            <h2 id="employer-contact-dialog-title" tabindex="-1" class="text-xl font-bold tracking-tight">Edit Info Kontak</h2>
            <button type="button" data-employer-dialog-close class="{{ $close }}" aria-label="Tutup informasi kontak">×</button>
        </header>
        <div class="{{ $body }} space-y-5">
            @error('profile', 'companyContact')
                <p role="alert" tabindex="-1" class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
            @enderror
            <dl>
                <dt class="mb-1 text-sm font-semibold">Email akun</dt>
                <dd class="text-sm text-slate-700 [overflow-wrap:anywhere]">{{ $user->email }}</dd>
            </dl>
            @if ($company)
                @include('profile.company-fields', [
                    'profile' => $company,
                    'fieldNames' => ['contact_email', 'website', 'phone'],
                    'requiredFields' => ['contact_email', 'phone'],
                    'fieldPrefix' => 'employer-contact-',
                    'fieldErrorBag' => 'companyContact',
                    'dashboardEditor' => true,
                ])
            @else
                <p class="text-sm text-slate-600">Lengkapi profil perusahaan untuk menambahkan kontak rekrutmen.</p>
            @endif
        </div>
        <footer class="{{ $footer }}">
            <button type="button" data-employer-dialog-close class="{{ $secondary }}">Kembali</button>
            @if ($company)
                <button type="submit" class="{{ $primary }}">Simpan Info Kontak</button>
            @else
                <a href="{{ $edit }}" data-employer-dialog-target="employer-profile-dialog" class="{{ $primary }}">Lengkapi Profil Perusahaan</a>
            @endif
        </footer>
    </form>
</dialog>
