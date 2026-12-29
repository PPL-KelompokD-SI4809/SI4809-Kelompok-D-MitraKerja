<footer class="border-t border-[#D9E5F7] bg-white">
    <div class="mx-auto max-w-7xl px-4 pt-9 sm:px-6 sm:pt-10 lg:px-8 lg:pt-12">
        <div class="grid gap-7 pb-8 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)] lg:gap-12 lg:pb-10">
            <div>
                <a href="{{ route('home') }}" class="link-hover inline-flex items-center gap-2 rounded-sm text-xl font-bold tracking-tight text-[#0B1A30] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0059D4]">
                    <img src="{{ asset('favicon.svg') }}" alt="" class="size-9" width="36" height="36">
                    <span>Mitra<span class="text-[#0062E3]">Kerja</span></span>
                </a>
                <p class="mt-3 max-w-xs text-sm leading-relaxed text-slate-600">
                    Temukan peluang kerja dan kelola rekrutmen di MitraKerja.
                </p>
            </div>

            <div class="grid grid-cols-2 gap-x-5 gap-y-7 sm:grid-cols-3 sm:gap-x-7">
                <nav aria-label="Jelajahi MitraKerja">
                    <h2 class="text-sm font-semibold text-[#0B1A30]">Jelajahi</h2>
                    <ul class="mt-3 grid gap-2.5 text-sm text-slate-600">
                        <li><a href="{{ route('vacancies.search') }}" class="link-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0059D4]">Cari Lowongan</a></li>
                        <li><a href="{{ route('home') }}#tentang-kami" class="link-hover focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0059D4]">Tentang Kami</a></li>
                    </ul>
                </nav>
                <div>
                    <h2 class="text-sm font-semibold text-[#0B1A30]">Legal</h2>
                    <ul class="mt-3 grid gap-2.5 text-sm text-slate-600">
                        <li>Kebijakan Privasi</li>
                        <li>Syarat dan Ketentuan</li>
                    </ul>
                </div>
                <div>
                    <h2 class="text-sm font-semibold text-[#0B1A30]">Bantuan</h2>
                    <ul class="mt-3 grid gap-2.5 text-sm text-slate-600">
                        <li>Kontak</li>
                    </ul>
                </div>
            </div>
        </div>

        <p class="border-t border-[#E4EDF9] py-5 text-xs text-slate-500">&copy; {{ date('Y') }} MitraKerja</p>
    </div>
</footer>
