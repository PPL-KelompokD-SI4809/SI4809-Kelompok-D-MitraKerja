<section id="pencocokan-lowongan" class="{{ $panel }} scroll-mt-24 p-5 sm:p-6" aria-labelledby="career-match-title" data-career-match="{{ route('jobseeker.career-match', absolute: false) }}">
    <div class="flex items-start gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">
            @include('dashboard.profile-icon', ['icon' => 'skills'])
        </span>
        <div class="min-w-0 flex-1">
            <h2 id="career-match-title" class="text-lg font-bold tracking-tight">Pencocokan Lowongan Otomatis</h2>
            <p id="career-match-help" class="mt-1 text-sm leading-relaxed text-slate-600">Temukan rekomendasi lowongan aktif berdasarkan analisis AI terhadap profil dan CV Anda.</p>
        </div>
        <label class="relative inline-flex min-h-10 shrink-0 cursor-pointer items-center">
            <input type="checkbox" role="switch" data-match-toggle aria-labelledby="career-match-title" aria-describedby="career-match-help career-match-state" aria-controls="career-match-content" class="peer absolute inset-0 z-10 m-0 size-full cursor-pointer opacity-0">
            <span class="pointer-events-none relative block h-6 w-11 rounded-full bg-slate-400 transition-colors after:absolute after:top-1 after:left-1 after:size-4 after:rounded-full after:bg-white after:transition-transform peer-checked:bg-[#0059D4] peer-checked:after:translate-x-5 peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[#0059D4] motion-reduce:transition-none motion-reduce:after:transition-none" aria-hidden="true"></span>
            <span id="career-match-state" class="sr-only" data-match-switch-text>Nonaktif</span>
        </label>
    </div>

    <div id="career-match-content" data-match-content class="mt-4 border-t border-[#E4EDF9] pt-5" hidden>
        <p class="text-sm font-semibold text-[#0B1A30]" aria-live="polite" data-match-status></p>
        <progress class="mt-2 h-2 w-full accent-[#0059D4]" data-match-progress max="100" value="0"
                  aria-label="Progres pencocokan lowongan" hidden></progress>
        <p class="mt-2 text-sm text-slate-600" data-match-note hidden>Teks CV tidak dapat dibaca. Pencocokan menggunakan field profil yang tersedia.</p>
        <div class="mt-2" data-match-results-panel hidden>
            <p class="text-sm leading-relaxed text-slate-600">Skor memperkirakan kecocokan profil dan CV dengan lowongan.</p>
            <ul class="mt-3 grid gap-3" data-match-results></ul>
        </div>
        <button type="button" data-match-retry class="mt-4 inline-flex min-h-10 cursor-pointer items-center rounded-lg border border-blue-200 px-4 text-sm font-semibold text-[#0059D4] hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2" hidden>Cocokkan lagi</button>
        <template data-match-result>
            <li class="rounded-xl border border-[#DCE8F9] bg-[#F8FAFD] p-4 sm:px-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="min-w-0 flex-1">
                        <h3 class="text-base font-bold leading-snug">
                            <a class="inline-flex items-center rounded-sm text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2"><span class="min-w-0 wrap-break-word" data-match-position></span> @include('partials.chevron-right')</a>
                        </h3>
                        <p class="mt-1 text-sm leading-relaxed text-slate-600 wrap-break-word" data-match-place></p>
                    </div>
                    <span class="shrink-0 rounded-full bg-[#E5EFFF] px-3 py-1.5 text-xs font-semibold text-[#0059D4] tabular-nums sm:text-sm"><span data-match-score></span> cocok</span>
                </div>
                <details class="group mt-2">
                    <summary class="inline-flex min-h-7 cursor-pointer items-center gap-1 rounded-sm text-sm font-semibold text-[#0059D4] hover:text-[#003F9E] focus-visible:outline-2 focus-visible:outline-offset-2 [&::-webkit-details-marker]:hidden">
                        <span class="group-open:hidden">Lihat alasan</span>
                        <span class="hidden group-open:inline">Sembunyikan alasan</span>
                        @include('partials.chevron-right', ['iconClass' => 'size-3 rotate-90 transition-transform group-open:-rotate-90 motion-reduce:transition-none'])
                    </summary>
                    <div class="mt-3 grid gap-2 border-t border-[#DCE8F9] pt-3 text-sm leading-relaxed text-slate-600">
                        <p class="wrap-break-word" data-match-reason></p>
                        <p class="wrap-break-word" data-match-gap hidden><span class="block font-semibold text-slate-700">Yang perlu dicek</span> <span data-match-gap-text></span></p>
                    </div>
                </details>
            </li>
        </template>
    </div>
</section>
