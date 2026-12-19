            <section class="jobseeker-showcase relative hidden min-h-screen flex-col overflow-hidden bg-[#E8F0FC] lg:flex" aria-label="MitraKerja">
                <div class="relative z-10 flex flex-col items-start gap-3">
                    @include('partials.auth-brand')
                    <a href="{{ route('home') }}" class="inline-flex items-center gap-2 rounded-lg py-1 text-sm font-medium text-slate-600 transition hover:text-[#0062E3] focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0062E3]"><svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 19-7-7 7-7M5 12h14"/></svg>Kembali ke beranda</a>

                </div>
                <div class="jobseeker-showcase-content relative z-10 mx-auto flex w-full max-w-xl flex-1 flex-col justify-center">
                    <div class="jobseeker-example relative mx-auto w-full max-w-md" aria-label="{{ $role === 'employer' ? 'Ilustrasi rekrutmen' : 'Contoh lowongan' }}">
                        <div class="absolute inset-3 -rotate-6 rounded-2xl bg-[#B9D7FF]" aria-hidden="true"></div>
                        <div class="jobseeker-example-card relative -rotate-3 rounded-2xl bg-white shadow-[0_12px_28px_rgba(19,60,122,0.22)]">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-[#E8F0FC] text-[#0055DF]" aria-hidden="true"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2M3 12h18m-11 0v2h4v-2"/></svg></span>
                                <div class="min-w-0 flex-1"><p class="text-lg font-semibold text-[#0B1A30]">{{ $role === 'employer' ? 'Kelola Lowongan' : 'Staff Administrasi' }}</p><span class="mt-2 block h-2.5 w-36 max-w-full rounded-full bg-[#D7E6FA]" aria-hidden="true"></span></div>
                                <svg class="size-6 shrink-0 self-start text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4Z"/></svg>
                            </div>
                        </div>
                        <div class="jobseeker-example-card relative rotate-2 rounded-2xl bg-white shadow-[0_12px_28px_rgba(19,60,122,0.22)]">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-[#E8F0FC] text-[#0055DF]" aria-hidden="true"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="4" y="4" width="16" height="12" rx="1"/><path d="m2 20 2-4h16l2 4H2Z"/></svg></span>
                                <div class="min-w-0 flex-1"><p class="text-lg font-semibold text-[#0B1A30]">{{ $role === 'employer' ? 'Temukan Kandidat' : 'IT Support' }}</p><span class="mt-2 block h-2.5 w-28 max-w-full rounded-full bg-[#D7E6FA]" aria-hidden="true"></span></div>
                                <svg class="size-6 shrink-0 self-start text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4Z"/></svg>
                            </div>
                        </div>
                        <div class="jobseeker-example-card relative -rotate-2 rounded-2xl bg-white shadow-[0_12px_28px_rgba(19,60,122,0.22)]">
                            <div class="flex items-center gap-4">
                                <span class="grid size-14 shrink-0 place-items-center rounded-xl bg-[#E8F0FC] text-[#0055DF]" aria-hidden="true"><svg class="size-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><path d="M3 11v2a2 2 0 0 0 2 2h3l3 5h2l-2-5 7 3V6L8 9H5a2 2 0 0 0-2 2ZM21 9v6"/></svg></span>
                                <div class="min-w-0 flex-1"><p class="text-lg font-semibold text-[#0B1A30]">{{ $role === 'employer' ? 'Pantau Lamaran' : 'Marketing Officer' }}</p><span class="mt-2 block h-2.5 w-32 max-w-full rounded-full bg-[#D7E6FA]" aria-hidden="true"></span></div>
                                <svg class="size-6 shrink-0 self-start text-slate-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16l-6-4-6 4Z"/></svg>
                            </div>
                        </div>
                    </div>
                    <p class="jobseeker-showcase-title max-w-xl font-bold tracking-tight text-[#0B1A30]">@if ($role === 'employer') Temukan Talenta<br>untuk Perusahaan Anda @else Langkah Baru<br>Menuju Karier Impian @endif</p>
                    <p class="mt-3 max-w-lg text-base leading-relaxed text-slate-600">{{ $role === 'employer' ? 'Kelola lowongan dan temukan kandidat yang tepat untuk kebutuhan perusahaan Anda.' : 'Temukan peluang kerja yang sesuai dengan keahlian dan minat Anda.' }}</p>
                </div>
                <img class="jobseeker-buildings pointer-events-none absolute inset-x-0 bottom-0 w-full" src="{{ asset('images/login-buildings.png') }}" alt="" aria-hidden="true">
            </section>
