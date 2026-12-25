<section id="cv" aria-labelledby="cv-title" class="scroll-mt-24 rounded-2xl border border-[#D9E5F7] bg-white p-5 sm:p-7">
    <div class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => 'cv'])</span>
        <h2 id="cv-title" class="text-xl font-bold tracking-tight">CV</h2>
    </div>

    @if ($detailsAvailable)
        @if (session('profile_detail_status.cv'))
            <p class="mt-3 text-sm font-medium text-emerald-800" role="status" tabindex="-1" data-profile-saved>{{ session('profile_detail_status.cv') }}</p>
        @endif
        @if ($details?->cv_path)
            <div class="mt-4 flex flex-wrap items-center gap-4 text-sm">
                <a href="{{ route('jobseeker.profile.cv.download') }}" class="font-semibold text-[#0062E3] hover:underline">Unduh CV tersimpan</a>
                <form method="POST" action="{{ route('jobseeker.profile.cv.delete') }}" data-profile-confirm="Hapus CV yang tersimpan? Anda bisa mengunggah CV baru setelahnya.">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="cursor-pointer font-semibold text-red-700 hover:underline">Hapus CV</button>
                </form>
            </div>
        @else
            <p class="mt-4 text-sm text-slate-600">Belum ada CV yang diunggah.</p>
        @endif

        <form method="POST" action="{{ route('jobseeker.profile.cv.upload') }}" enctype="multipart/form-data" class="mt-5 space-y-3" data-profile-form>
            @csrf
            @include('profile.cv-fields')
            @include('profile.save-actions', ['saveLabel' => $details?->cv_path ? 'Ganti CV' : 'Unggah CV'])
        </form>
    @else
        <p class="mt-2 text-sm text-slate-600">Unggah, ganti, dan hapus CV belum tersedia di lingkungan ini.</p>
    @endif
</section>
