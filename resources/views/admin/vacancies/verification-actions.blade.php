@php
    $choices = [
        \App\Models\JobVacancy::STATUS_REJECTED => [
            'label' => 'Tolak pengajuan',
            'prompt' => 'Alasan penolakan',
            'placeholder' => 'Jelaskan ketentuan yang belum dipenuhi oleh pengajuan ini.',
            'submit' => 'Tolak pengajuan',
            'style' => 'border-red-200 bg-red-50 text-red-800 hover:bg-red-100 focus-visible:outline-red-700',
        ],
        \App\Models\JobVacancy::STATUS_NEEDS_REVISION => [
            'label' => 'Minta perbaikan',
            'prompt' => 'Bagian yang perlu diperbaiki',
            'placeholder' => 'Contoh: Jelaskan tanggung jawab harian dan lokasi penempatan.',
            'submit' => 'Kirim permintaan perbaikan',
            'style' => 'border-amber-200 bg-amber-50 text-amber-950 hover:bg-amber-100 focus-visible:outline-amber-700',
        ],
    ];
    $previousDecision = old('decision');
    $previousNote = old('decision_note');
    $restore = $errors->has('decision_note') && is_string($previousDecision) && isset($choices[$previousDecision]);
@endphp

<section class="rounded-2xl border border-[#D9E5F7] bg-white p-6 sm:p-8" aria-labelledby="decision-heading" data-verification-actions>
    <div class="flex flex-wrap items-center justify-between gap-x-6 gap-y-4">
        <h2 id="decision-heading" class="text-xl font-semibold">Keputusan verifikasi</h2>
        <div class="flex flex-wrap items-center gap-2.5">
            @foreach ($choices as $value => $choice)
                <button type="button" class="inline-flex min-h-10 cursor-pointer items-center justify-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 {{ $choice['style'] }}"
                        aria-haspopup="dialog" aria-controls="verification-note-dialog"
                        data-decision="{{ $value }}" data-title="{{ $choice['label'] }}" data-prompt="{{ $choice['prompt'] }}"
                        data-placeholder="{{ $choice['placeholder'] }}" data-submit="{{ $choice['submit'] }}"
                        @if ($value === \App\Models\JobVacancy::STATUS_REJECTED) data-danger @endif>
                    {{ $choice['label'] }}
                </button>
            @endforeach
            @include('admin.vacancies.publish-button', ['emphasized' => true])
        </div>
    </div>

    <dialog id="verification-note-dialog" aria-labelledby="verification-note-title"
            class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-xl overflow-y-auto rounded-2xl border border-[#D9E5F7] bg-white p-0 text-[#0B1A30] shadow-2xl backdrop:bg-slate-950/35"
            @if ($restore) data-restore-decision="{{ $previousDecision }}" @endif>
        <form method="POST" action="{{ route('admin.vacancies.decide', ['id' => $vacancy->id, ...($filters ?? [])]) }}">
            @csrf
            @method('PATCH')
            <input type="hidden" name="decision" value="{{ $restore ? $previousDecision : '' }}">
            <header class="border-b border-blue-100 bg-[#F8FBFF] px-6 py-4">
                <h2 id="verification-note-title" class="text-xl font-bold"></h2>
                <p class="mt-1 break-words text-sm text-slate-600">{{ $vacancy->position }}</p>
            </header>
            <div class="px-6 py-5">
                <label for="decision_note" class="block text-sm font-semibold">
                    <span data-note-prompt></span> <span class="text-red-600" aria-hidden="true">*</span>
                </label>
                <textarea id="decision_note" name="decision_note" rows="4" minlength="10" maxlength="2000" required
                          aria-describedby="decision-note-hint{{ $restore ? ' decision-note-error' : '' }}"
                          @if ($restore) aria-invalid="true" @endif
                          class="mt-2 w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-sm text-slate-900 focus:border-[#0055DF] focus:outline-none focus:ring-2 focus:ring-blue-200">{{ $restore && is_string($previousNote) ? $previousNote : '' }}</textarea>
                @if ($restore)
                    <p id="decision-note-error" class="mt-2 text-sm text-red-700" role="alert">{{ $errors->first('decision_note') }}</p>
                @endif
                <p id="decision-note-hint" class="mt-2 text-xs text-slate-600">Minimal 10 karakter. Catatan ini akan ditampilkan kepada perusahaan.</p>
            </div>
            <footer class="flex flex-wrap justify-end gap-3 border-t border-blue-100 bg-[#F8FBFF] px-6 py-4">
                <button type="button" data-note-cancel class="min-h-11 cursor-pointer rounded-xl border border-slate-200 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-[#0055DF]">Batal</button>
                <button type="submit" class="min-h-11 cursor-pointer rounded-xl bg-amber-800 px-5 py-2 text-sm font-semibold text-white hover:bg-amber-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-amber-800 data-[danger]:bg-red-700 data-[danger]:hover:bg-red-800 data-[danger]:focus-visible:outline-red-700"></button>
            </footer>
        </form>
    </dialog>
</section>
