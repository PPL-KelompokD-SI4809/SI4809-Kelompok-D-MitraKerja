<div data-toast @if ($toastError) data-toast-error @endif
     class="site-toast pointer-events-auto grid grid-cols-[auto_minmax(0,1fr)_auto] items-center gap-3 rounded-2xl border border-[#D9E5F7] bg-white px-3.5 py-3 text-[#0B1A30] shadow-[0_12px_32px_rgba(11,26,48,0.12)]">
    <span class="grid size-10 place-items-center rounded-xl {{ $toastError ? 'bg-red-50 text-red-700' : 'bg-emerald-50 text-emerald-700' }}" aria-hidden="true">
        <svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            @if ($toastError)
                <circle cx="12" cy="12" r="9"/><path d="M12 8v4m0 4h.01"/>
            @else
                <path d="m5 12 4 4L19 6"/>
            @endif
        </svg>
    </span>
    <p data-toast-message role="{{ $toastError ? 'alert' : 'status' }}" class="text-sm leading-snug font-semibold [overflow-wrap:anywhere]">{{ $toastMessage }}</p>
    <button type="button" data-toast-close aria-label="Tutup pemberitahuan" class="grid size-9 cursor-pointer place-items-center rounded-lg text-slate-500 hover:bg-slate-100 hover:text-slate-800 focus-visible:outline-2 focus-visible:outline-blue-600">
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6"/></svg>
    </button>
</div>
