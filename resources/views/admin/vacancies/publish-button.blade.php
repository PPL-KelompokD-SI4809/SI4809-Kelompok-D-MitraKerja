<form method="POST" action="{{ route('admin.vacancies.approve', ['id' => $vacancy->id, ...($filters ?? [])]) }}"
      data-confirm-title="Setujui &amp; publikasikan lowongan?"
      data-confirm-message="Lowongan {{ $vacancy->position ?: 'tanpa judul' }} akan langsung tampil di halaman Cari Lowongan dan bisa dilamar."
      data-confirm-label="Setujui &amp; Publikasikan" data-confirm-danger="false" data-confirm-success="true">
    @csrf
    <input type="hidden" name="approval_note" data-confirm-note-input>
    <button type="submit" aria-haspopup="dialog" aria-controls="action-confirmation"
            @class([
                'inline-flex min-h-10 cursor-pointer items-center justify-center rounded-lg border px-3.5 py-2 text-sm font-semibold transition-colors focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-emerald-700',
                'border-emerald-700 bg-emerald-700 text-white hover:border-emerald-800 hover:bg-emerald-800' => $emphasized ?? false,
                'border-emerald-200 bg-white text-emerald-800 hover:bg-emerald-50' => ! ($emphasized ?? false),
            ])>
        Setujui &amp; Publikasikan
    </button>
</form>
