<div>
    <label for="profile-about" class="mb-2 block text-sm font-semibold">Ringkasan profesional</label>
    <textarea id="profile-about" name="about" rows="5" maxlength="800"
              aria-describedby="about-hint{{ $errors->getBag($errorBag)->has('about') ? ' about-error' : '' }}"
              @if ($errors->getBag($errorBag)->has('about')) aria-invalid="true" @endif
              class="block w-full resize-y rounded-xl border border-slate-200 px-4 py-3 text-sm outline-none focus:border-[#0062E3] focus:ring-4 focus:ring-blue-100">{{ is_string($aboutValue) ? $aboutValue : '' }}</textarea>
    <p id="about-hint" class="mt-1.5 text-xs text-slate-600">Opsional, maksimal 800 karakter.</p>
    @error('about', $errorBag)
        <p id="about-error" class="mt-2 text-sm text-red-700" role="alert">{{ $message }}</p>
    @enderror
</div>
