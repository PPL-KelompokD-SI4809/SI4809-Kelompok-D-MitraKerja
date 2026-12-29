<dialog id="action-confirmation" aria-labelledby="action-confirmation-title" aria-describedby="action-confirmation-message"
        class="fixed inset-0 m-auto max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-[26rem] overflow-y-auto rounded-2xl border border-[#D9E5F7] bg-white p-6 text-[#0B1A30] shadow-[0_16px_40px_rgba(11,26,48,0.15)] backdrop:bg-slate-950/35">
    <form method="dialog">
        <div class="flex items-start justify-between gap-3">
            <h2 id="action-confirmation-title" class="min-w-0 pt-1 text-xl leading-snug font-bold tracking-tight [overflow-wrap:anywhere]"></h2>
            <button type="submit" value="close" aria-label="Tutup dialog" class="-mt-1 -mr-1 grid size-9 shrink-0 cursor-pointer place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-blue-600">
                <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
            </button>
        </div>
        <p id="action-confirmation-message" class="mt-1 text-sm leading-relaxed whitespace-pre-line text-slate-600 [overflow-wrap:anywhere]"></p>
        <div data-confirm-note-field hidden class="mt-4">
            <label for="action-confirmation-note" class="block text-sm font-semibold">
                Catatan tambahan <span class="font-normal text-slate-600">(opsional)</span>
            </label>
            <textarea id="action-confirmation-note" rows="3" maxlength="2000" disabled
                      aria-describedby="action-confirmation-note-hint"
                      class="mt-1.5 w-full resize-y rounded-lg border border-slate-300 bg-white px-3 py-2 text-sm focus-visible:outline-2 focus-visible:outline-emerald-700"></textarea>
            <p id="action-confirmation-note-hint" class="mt-1 text-xs text-slate-600">Catatan disimpan di riwayat verifikasi dan dapat dilihat perusahaan.</p>
        </div>
        <div class="mt-5 grid grid-cols-2 gap-2.5">
            <button type="submit" value="cancel" autofocus class="min-h-11 min-w-0 cursor-pointer rounded-xl border border-slate-200 px-2 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600">Batal</button>
            <button type="submit" value="confirm" class="min-h-11 min-w-0 cursor-pointer rounded-xl bg-[#0059D4] px-2 py-2 text-sm font-semibold text-white hover:bg-[#0049B5] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 data-[danger]:bg-red-700 data-[danger]:hover:bg-red-800 data-[success]:bg-emerald-700 data-[success]:hover:bg-emerald-800 data-[success]:focus-visible:outline-emerald-700"></button>
        </div>
    </form>
</dialog>
