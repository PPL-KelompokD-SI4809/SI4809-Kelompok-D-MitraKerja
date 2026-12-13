<section class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:p-8" aria-labelledby="verification-history-heading">
    <div class="flex flex-wrap items-center justify-between gap-3">
        <h2 id="verification-history-heading" class="text-xl font-semibold text-[#0B1A30]">Riwayat keputusan verifikasi</h2>
        <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-700">{{ $decisions->count() }} catatan</span>
    </div>

    @if ($decisions->isEmpty())
        <p class="mt-4 text-sm text-slate-600">Belum ada riwayat keputusan verifikasi untuk pengajuan ini.</p>
    @else
        <ol class="mt-5 space-y-4">
            @foreach ($decisions as $item)
                <li class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <span class="inline-block rounded-full px-3 py-1 text-xs font-semibold {{ $item->badgeClass() }}">{{ $item->decisionLabel() }}</span>
                        @if ($item->decided_at)
                            <time datetime="{{ $item->decided_at->toIso8601String() }}" class="text-xs font-medium text-slate-500">
                                {{ $item->decided_at->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }} WIB
                            </time>
                        @endif
                    </div>
                    @if ($item->note !== null && $item->note !== '')
                        <p class="mt-3 text-sm leading-relaxed break-words whitespace-pre-wrap text-slate-700">{{ $item->note }}</p>
                    @else
                        <p class="mt-3 text-sm italic text-slate-500">Tidak ada catatan tambahan.</p>
                    @endif
                </li>
            @endforeach
        </ol>
    @endif
</section>
