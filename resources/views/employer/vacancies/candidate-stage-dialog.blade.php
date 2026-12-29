@php
    $invalid = $errors->any() && $invalidApplication === $application->id;
    $selectedStatus = $invalid ? old('status', $application->status) : $application->status;
    if (! in_array($selectedStatus, \App\Enums\ApplicationStatus::values(), true)) {
        $selectedStatus = $application->status;
    }
    $note = $invalid ? old('candidate_note', $application->candidate_note) : $application->candidate_note;
    $errorTitle = $invalid && $errors->has('status');
    $errorNote = $invalid && $errors->has('candidate_note');
@endphp

<dialog id="{{ $stageDialog }}" data-employer-dialog aria-labelledby="{{ $stageDialog }}-title"
        @if ($invalid) data-employer-dialog-open @endif
        class="candidate-stage-dialog fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl border border-[#D9E5F7] bg-white p-0 text-[#0B1A30] shadow-2xl backdrop:bg-slate-950/35">
    <form method="POST" action="{{ route('employer.vacancies.applications.update-status', ['vacancy' => $vacancy->id, 'application' => $application->id, ...$activeFilters]) }}">
        @csrf
        @method('PATCH')
        <header class="flex items-start justify-between gap-3 border-b border-blue-100 bg-[#F8FBFF] px-6 py-4">
            <div class="min-w-0">
                <h2 id="{{ $stageDialog }}-title" tabindex="-1" class="text-xl font-bold">Ubah tahap seleksi</h2>
                <p class="mt-1 text-sm text-slate-600 [overflow-wrap:anywhere]">{{ $candidateName }}</p>
            </div>
            <button type="button" data-employer-dialog-close aria-label="Tutup tahap seleksi"
                    class="grid size-9 shrink-0 cursor-pointer place-items-center rounded-lg text-2xl text-slate-600 hover:bg-blue-100 focus-visible:outline-2 focus-visible:outline-[#0059D4]">×</button>
        </header>

        <div class="space-y-5 px-6 py-5">
            <div class="form-select-ui">
                <label for="{{ $stageDialog }}-status" class="mb-1.5 block text-sm font-semibold">Tahap seleksi</label>
                <div class="vacancy-select-wrap" data-candidate-status-select>
                    <select id="{{ $stageDialog }}-status" name="status" required
                            @if ($errorTitle) aria-invalid="true" aria-describedby="{{ $stageDialog }}-status-error" @endif
                            class="vacancy-select min-h-11 w-full rounded-lg border border-slate-300 bg-white px-3.5 py-2 text-sm focus-visible:outline-2 focus-visible:outline-[#0059D4]">
                        @foreach ($statuses as $statusOption)
                            <option value="{{ $statusOption->value }}" @selected($selectedStatus === $statusOption->value)>{{ $statusOption->label() }}</option>
                        @endforeach
                    </select>
                    <svg class="vacancy-select-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                </div>
                @if ($errorTitle)
                    <p id="{{ $stageDialog }}-status-error" class="mt-2 text-sm text-red-700" role="alert" tabindex="-1">{{ $errors->first('status') }}</p>
                @endif
            </div>

            <div>
                <label for="{{ $stageDialog }}-note" class="mb-1.5 block text-sm font-semibold">
                    Catatan untuk kandidat <span class="font-normal text-slate-600">(opsional)</span>
                </label>
                <textarea id="{{ $stageDialog }}-note" name="candidate_note" rows="3" maxlength="1000"
                          placeholder="Contoh: Jadwal wawancara atau langkah selanjutnya"
                          aria-describedby="{{ $stageDialog }}-note-hint{{ $errorNote ? ' '.$stageDialog.'-note-error' : '' }}"
                          @if ($errorNote) aria-invalid="true" @endif
                          class="w-full resize-y rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm focus-visible:outline-2 focus-visible:outline-[#0059D4]">{{ is_string($note) ? $note : '' }}</textarea>
                <p id="{{ $stageDialog }}-note-hint" class="mt-1 text-xs text-slate-600">Catatan ini dapat dilihat oleh kandidat.</p>
                @if ($errorNote)
                    <p id="{{ $stageDialog }}-note-error" class="mt-2 text-sm text-red-700" role="alert">{{ $errors->first('candidate_note') }}</p>
                @endif
            </div>
        </div>

        <footer class="flex flex-wrap justify-end gap-2.5 border-t border-blue-100 bg-[#F8FBFF] px-6 py-4">
            <button type="button" data-employer-dialog-close class="min-h-11 cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#0059D4]">Batal</button>
            <button type="submit" class="min-h-11 cursor-pointer rounded-xl bg-[#0059D4] px-5 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4]">Simpan tahap</button>
        </footer>
    </form>
</dialog>
