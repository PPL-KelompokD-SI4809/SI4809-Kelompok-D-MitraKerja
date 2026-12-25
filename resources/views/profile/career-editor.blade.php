<section id="{{ $section }}" class="scroll-mt-24 rounded-2xl border border-[#D9E5F7] bg-white" aria-labelledby="{{ $section }}-title">
    @if ($careerAvailable)
        <details class="group" @if ($errors->getBag($section)->any()) open @endif>
            <summary class="cursor-pointer list-none rounded-2xl px-5 py-5 outline-none hover:bg-[#F8FBFF] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0059D4] sm:px-7 [&::-webkit-details-marker]:hidden">
                <span class="flex items-center justify-between gap-3">
                    <span class="flex min-w-0 items-center gap-3">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-[#E5EFFF] text-[#0059D4]">@include('dashboard.profile-icon', ['icon' => $icon])</span>
                        <span id="{{ $section }}-title" class="text-xl font-bold tracking-tight">{{ $title }}</span>
                    </span>
                    <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-blue-50 text-[#0059D4] group-hover:bg-blue-100">
                        <span class="group-open:hidden">@include('dashboard.profile-icon', ['icon' => 'edit'])</span>
                        <span class="hidden group-open:inline">@include('dashboard.profile-icon', ['icon' => 'chevron-up'])</span>
                    </span>
                </span>
                <span class="mt-3 block group-open:hidden">{{ $preview }}</span>
            </summary>

            <form action="{{ route($routeName) }}" method="POST" class="space-y-4 border-t border-[#E1EBF9] px-5 py-5 sm:px-7"
                  data-profile-form @if ($errors->getBag($section)->any()) data-profile-unsaved @endif>
                @csrf
                @method('PATCH')
                @error('section', $section)
                    <p class="text-sm text-red-700" role="alert">{{ $message }}</p>
                @enderror
                {{ $slot }}
                @include('profile.save-actions', ['saveLabel' => 'Simpan '.$title])
            </form>
        </details>
    @else
        <div class="px-5 py-5 sm:px-7">
            <h2 id="{{ $section }}-title" class="text-xl font-bold tracking-tight">{{ $title }}</h2>
            <p class="mt-2 text-sm text-slate-600">Penyimpanan bagian ini belum tersedia.</p>
        </div>
    @endif

    @if (session('profile_detail_status.'.$section))
        <p class="mx-5 mb-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 sm:mx-7" role="status" tabindex="-1" data-profile-saved>{{ session('profile_detail_status.'.$section) }}</p>
    @endif
</section>
