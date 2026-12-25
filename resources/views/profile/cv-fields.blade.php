<label for="cv-file" class="block text-sm font-semibold">{{ $details?->cv_path ? 'Pilih PDF pengganti' : 'Pilih berkas PDF' }} <span class="text-red-600" aria-hidden="true">*</span></label>
<input id="cv-file" name="cv" type="file" accept=".pdf,application/pdf" required
       aria-describedby="cv-help{{ $errors->cv->has('cv') ? ' cv-error' : '' }}"
       @if ($errors->cv->has('cv')) aria-invalid="true" @endif
       class="block w-full max-w-lg rounded-xl border border-slate-200 px-3 py-2 text-sm file:mr-3 file:cursor-pointer file:rounded-md file:bg-blue-50 file:px-3 file:py-2 file:font-medium file:text-[#0062E3]">
<p id="cv-help" class="text-xs text-slate-600">PDF, maksimal 5 MB.</p>
@error('cv', 'cv')
    <p id="cv-error" class="text-sm text-red-700" role="alert">{{ $message }}</p>
@enderror
