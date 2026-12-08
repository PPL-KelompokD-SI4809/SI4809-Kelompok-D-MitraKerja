@php
    [$statusLabel, $statusClass] = match ($status) {
        'draft' => ['Draft', 'bg-slate-100 text-slate-700'],
        'pending_verification' => ['Menunggu verifikasi', 'bg-blue-100 text-blue-800'],
        'approved' => ['Disetujui', 'bg-green-50 text-green-800'],
        'rejected' => ['Ditolak', 'bg-red-50 text-red-800'],
        'needs_revision' => ['Perlu perbaikan', 'bg-amber-100 text-amber-900'],
        default => [\Illuminate\Support\Str::headline($status) ?: 'Status belum tersedia', 'bg-slate-100 text-slate-700'],
    };
@endphp

<span class="inline-block max-w-full rounded-full px-3 py-1 text-xs font-semibold break-words {{ $statusClass }}">{{ $statusLabel }}</span>
