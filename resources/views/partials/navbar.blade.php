@php
    $onHome = request()->routeIs('home');
    $home = $onHome ? '' : route('home');
    $jobSearch = route('vacancies.search');
    $expandedNav = auth()->user()?->isJobSeeker();
    $employerWorkspace = auth()->user()?->isEmployer()
        && request()->routeIs('dashboard.employer', 'employer.*', 'kelola-lowongan.*');
    $adminWorkspace = auth()->user()?->isAdmin() && request()->routeIs('admin.dashboard', 'admin.vacancies.*');
    $showInAppNotifications = $expandedNav || $employerWorkspace;
    $navUnseen = $showInAppNotifications ? auth()->user()->unseenInboxNotifications()->count() : 0;
    $navStageUpdates = $expandedNav ? auth()->user()->unseenApplicationStageUpdates()->count() : 0;
    $adminSubmissions = request()->routeIs('admin.vacancies.submissions')
        || (request()->routeIs('admin.vacancies.show') && request()->query('from') === 'submissions');
    $homeIcon = 'M3 10.5 12 3l9 7.5V21h-6v-6H9v6H3z';
    $notificationIcon = 'M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9Zm-8 12a2 2 0 0 0 4 0';
    $employerNavigation = [
        ['dashboard.employer', ['dashboard.employer'], 'Dashboard', $homeIcon],
        ['kelola-lowongan.index', ['kelola-lowongan.*', 'employer.drafts.*', 'employer.vacancies.*'], 'Kelola Lowongan', 'M4 7h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Zm4 0V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M3 13h18m-9 0v2'],
        ['employer.notifications', ['employer.notifications'], 'Notifikasi', $notificationIcon],
    ];
    $workspaceNavigation = $adminWorkspace ? [
        ['admin.dashboard', ! $adminSubmissions, 'Beranda', $homeIcon],
        ['admin.vacancies.submissions', $adminSubmissions, 'Daftar Pengajuan', 'M8 4H6a2 2 0 0 0-2 2v14h16V6a2 2 0 0 0-2-2h-2M8 3h8v4H8zm0 9h8m-8 4h8'],
    ] : array_map(fn ($item) => [$item[0], request()->routeIs(...$item[1]), $item[2], $item[3]], $employerNavigation);
    $navigation = [
        ['hero', 'Beranda', $homeIcon],
        ['lowongan-terbaru', 'Cari Lowongan', 'M4 7h16a1 1 0 0 1 1 1v11a1 1 0 0 1-1 1H4a1 1 0 0 1-1-1V8a1 1 0 0 1 1-1Zm4 0V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M3 13h18m-9 0v2'],
        ['jobseeker.applications.status.index', 'Lamaran Saya', 'M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2M9 5a2 2 0 0 1 2-2h2a2 2 0 0 1 2 2M9 5h6M9 12h6M9 16h4'],
        ['jobseeker.notifikasi', 'Notifikasi', $notificationIcon],
        ['tentang-kami', 'Tentang Kami', 'M12 11v5m0-8h.01M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z'],
    ];
    $navItem = 'min-w-20 flex-col items-center justify-center gap-1.5 border-b-2 border-transparent px-2 pt-0.5 text-[13px] leading-none font-medium whitespace-nowrap';
    $accountNavWidth = 'w-28 shrink-0';
    $publicNavWidth = $expandedNav ? $accountNavWidth : 'md:min-w-24 lg:min-w-28';
    $isJobSeekerNavActive = fn ($section) => request()->routeIs($section === 'jobseeker.applications.status.index' ? 'jobseeker.applications.*' : $section);
    $navLink = 'site-nav-link text-slate-600 hover:text-[#0059D4] focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[#0062E3] aria-[current=location]:border-[#0B1A30] aria-[current=location]:text-[#0B1A30]';
@endphp
<header id="main-header" @if ($showInAppNotifications) data-notification-count-url="{{ route('notifications.count') }}" @endif
        class="sticky top-0 z-40 border-b border-slate-200 bg-white transition-shadow duration-200">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex h-[72px] items-center justify-between {{ $expandedNav ? 'lg:grid' : 'md:grid' }} {{ $showInAppNotifications ? 'md:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] md:gap-3' : 'md:grid-cols-[1fr_auto_1fr]' }}">

            {{-- ===== Brand / Logo MitraKerja ===== --}}
            <a href="{{ $adminWorkspace ? route('admin.dashboard') : $home.'#hero' }}" class="group flex shrink-0 items-center gap-2 rounded-sm focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-[#0059D4] md:justify-self-start">
                {{-- Logo SVG (dua figur manusia, biru + oranye) --}}
                <div class="flex-shrink-0 motion-safe:transition-transform motion-safe:group-hover:scale-105">
                    <svg class="h-9 w-auto" viewBox="0 0 48 36" fill="none" xmlns="http://www.w3.org/2000/svg" aria-hidden="true">
                        {{-- Figur kiri biru --}}
                        <circle cx="14" cy="8" r="5" fill="#0062E3"/>
                        <path d="M6 31C6 23 9.5 17 15.5 17C18.2 17 20.6 18.5 22 21" stroke="#0062E3" stroke-width="4.5" stroke-linecap="round"/>
                        {{-- Figur kanan oranye --}}
                        <circle cx="28" cy="8" r="5" fill="#F59E0B"/>
                        <path d="M22 21C23.4 18.5 25.8 17 28.5 17C34.5 17 38 23 38 31" stroke="#0062E3" stroke-width="4.5" stroke-linecap="round"/>
                        {{-- Titik koneksi --}}
                        <circle cx="22" cy="21" r="2.5" fill="#0062E3"/>
                    </svg>
                </div>
                <div class="flex flex-col leading-none">
                    <span class="text-[19px] font-bold tracking-tight text-[#0F172A] md:text-[23px] md:text-[#0059D4]">
                        Mitra<span class="text-[#0059D4]">Kerja</span>
                    </span>
                    <span class="mt-[3px] text-[10.5px] leading-tight font-medium text-gray-500 md:hidden">
                        Kementerian Ketenagakerjaan<br>Republik Indonesia
                    </span>
                </div>
            </a>

            {{-- ===== Navigasi Desktop ===== --}}
            <nav class="site-desktop-nav relative hidden h-full items-stretch justify-center gap-1 {{ $expandedNav ? 'lg:flex' : 'md:flex' }} {{ $showInAppNotifications ? '' : 'xl:gap-2' }}" aria-label="Navigasi Utama">
                <span class="site-nav-indicator" aria-hidden="true"></span>
                @if ($employerWorkspace || $adminWorkspace)
                    @foreach ($workspaceNavigation as [$routeName, $active, $label, $icon])
                        <a href="{{ route($routeName) }}" @if ($active) aria-current="page" @endif
                           class="{{ $navItem }} {{ $navLink }} {{ $employerWorkspace ? $accountNavWidth : 'md:min-w-28' }} flex aria-[current=page]:border-[#0062E3] aria-[current=page]:text-[#0062E3]">
                            @if ($routeName === 'employer.notifications')
                                @include('partials.navbar-notification-icon', ['iconPath' => $icon, 'count' => $navUnseen, 'countKey' => 'unseen_inbox', 'countLabel' => 'notifikasi baru'])
                            @else
                                @include('partials.navbar-icon', ['path' => $icon])
                            @endif
                            {{ $label }}
                        </a>
                    @endforeach
                @else
                    @foreach ($navigation as [$section, $label, $icon])
                        @continue($expandedNav && $section === 'tentang-kami')
                        @if ($section === 'lowongan-terbaru')
                            <a href="{{ route('vacancies.search') }}"
                               @if (request()->routeIs('vacancies.*')) aria-current="page" @endif
                               class="{{ $navItem }} {{ $navLink }} {{ $publicNavWidth }} flex aria-[current=page]:border-[#0062E3] aria-[current=page]:text-[#0062E3]">
                                @include('partials.navbar-icon', ['path' => $icon])
                                {{ $label }}
                            </a>
                        @elseif (!str_starts_with($section, 'jobseeker.'))
                            <a href="{{ $home }}#{{ $section }}" data-nav-section="{{ $section }}"
                               @if ($onHome && $section === 'hero') aria-current="location" @endif
                               class="{{ $navItem }} {{ $navLink }} {{ $publicNavWidth }} flex">
                                @include('partials.navbar-icon', ['path' => $icon])
                                {{ $label }}
                            </a>
                        @elseif ($expandedNav)
                            <a href="{{ route($section) }}" @if ($isJobSeekerNavActive($section)) aria-current="page" @endif
                               class="{{ $navItem }} {{ $navLink }} {{ $publicNavWidth }} flex aria-[current=page]:border-[#0062E3] aria-[current=page]:text-[#0062E3]">
                                @if ($section === 'jobseeker.notifikasi')
                                    @include('partials.navbar-notification-icon', ['iconPath' => $icon, 'count' => $navUnseen, 'countKey' => 'unseen_inbox', 'countLabel' => 'notifikasi baru'])
                                @elseif ($section === 'jobseeker.applications.status.index')
                                    @include('partials.navbar-notification-icon', ['iconPath' => $icon, 'count' => $navStageUpdates, 'countKey' => 'unread_stage_updates', 'countLabel' => 'pembaruan tahap baru'])
                                @else
                                    @include('partials.navbar-icon', ['path' => $icon])
                                @endif
                                {{ $label }}
                            </a>
                        @endif
                    @endforeach
                @endif
            </nav>

            {{-- ===== Tombol Masuk (Desktop) ===== --}}
            <div class="hidden h-full items-center justify-self-end gap-2 {{ $expandedNav ? 'lg:flex' : 'md:flex' }} lg:gap-3">
                @auth
                    @include('partials.navbar-account', ['desktop' => true, 'employerWorkspace' => $employerWorkspace, 'adminWorkspace' => $adminWorkspace])
                @else
                <a href="{{ route('login') }}"
                        class="inline-flex items-center justify-center px-5 py-2 text-sm font-semibold text-white bg-[#0062E3] rounded-lg hover:bg-blue-700 active:scale-95 transition cursor-pointer">
                    Masuk
                </a>
                <button type="button" onclick="openAuthModal('daftar')" class="inline-flex items-center justify-center px-5 py-2 text-sm font-semibold text-[#0062E3] bg-white border border-[#0062E3] rounded-lg hover:bg-blue-50 active:scale-95 transition cursor-pointer">Daftar</button>
                @endauth
            </div>

            {{-- ===== Hamburger Menu (Mobile) ===== --}}
            <button type="button"
                    id="btn-mobile-menu"
                    onclick="toggleMobileMenu()"
                    class="{{ $expandedNav ? 'lg:hidden' : 'md:hidden' }} grid size-11 cursor-pointer place-items-center rounded-lg text-gray-600 transition hover:bg-gray-100 hover:text-gray-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#0062E3]"
                    aria-label="Buka menu navigasi"
                    aria-controls="mobile-menu"
                    aria-expanded="false">
                <svg id="icon-hamburger" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
                <svg id="icon-close" class="h-6 w-6 hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                </svg>
            </button>

        </div>
    </div>

    {{-- ===== Dropdown Menu Mobile ===== --}}
    <div id="mobile-menu"
         class="hidden {{ $expandedNav ? 'lg:hidden' : 'md:hidden' }} bg-white border-t border-gray-100 shadow-lg"
         aria-hidden="true">
        <div class="max-w-7xl mx-auto px-4 py-4 space-y-1">
            @if ($employerWorkspace || $adminWorkspace)
                @foreach ($workspaceNavigation as [$routeName, $active, $label])
                    <a href="{{ route($routeName) }}" @if ($active) aria-current="page" @endif onclick="closeMobileMenu()"
                       class="block rounded-lg px-4 py-3 text-sm font-medium hover:bg-blue-50 aria-[current=page]:bg-blue-50 aria-[current=page]:text-blue-700">{{ $label }}</a>
                @endforeach
            @else
                <a href="{{ $home }}#hero" data-nav-section="hero"
                   @if ($onHome) aria-current="location" @endif
                   onclick="closeMobileMenu()"
                   class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-50 aria-[current=location]:bg-blue-50 aria-[current=location]:font-semibold aria-[current=location]:text-[#0062E3]">
                    Beranda
                </a>
                <a href="{{ route('vacancies.search') }}"
                   @if (request()->routeIs('vacancies.*')) aria-current="page" @endif
                   onclick="closeMobileMenu()"
                   class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 aria-[current=page]:bg-blue-50 aria-[current=page]:font-semibold aria-[current=page]:text-[#0062E3]">
                    Cari Lowongan
                </a>
                <a href="{{ $home }}#tentang-kami" data-nav-section="tentang-kami"
                   onclick="closeMobileMenu()"
                   class="flex items-center gap-2 rounded-xl px-4 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50 aria-[current=location]:bg-blue-50 aria-[current=location]:font-semibold aria-[current=location]:text-[#0062E3]">
                    Tentang Kami
                </a>
                @if ($expandedNav)
                    @foreach ($navigation as [$section, $label])
                        @if (str_starts_with($section, 'jobseeker.'))
                            <a href="{{ route($section) }}" @if ($isJobSeekerNavActive($section)) aria-current="page" @endif
                               class="block rounded-lg px-4 py-3 text-sm font-medium hover:bg-blue-50 aria-[current=page]:bg-blue-50 aria-[current=page]:text-blue-700">{{ $label }}</a>
                        @endif
                    @endforeach
                @endif
            @endif
            <div class="pt-3 mt-2 border-t border-gray-100 flex flex-col gap-2">
                @auth
                    @include('partials.navbar-account', ['employerWorkspace' => $employerWorkspace, 'adminWorkspace' => $adminWorkspace])
                @else
                <a href="{{ route('login') }}"
                        class="w-full text-center px-4 py-3 bg-[#0062E3] text-sm font-semibold rounded-xl text-white hover:bg-blue-700 cursor-pointer transition">
                    Masuk
                </a>
                <button type="button" onclick="closeMobileMenu(); openAuthModal('daftar')" class="w-full text-center px-4 py-3 border border-[#0062E3] text-sm font-semibold rounded-xl text-[#0062E3] hover:bg-blue-50 cursor-pointer transition">Daftar</button>
                @endauth
            </div>
        </div>
    </div>
    <div class="page-loading-bar pointer-events-none absolute inset-x-0 top-full h-[3px] overflow-hidden"
         data-page-loading role="progressbar" aria-label="Memuat halaman" hidden></div>
</header>

<script>
    // ===== Toggle Mobile Menu =====
    function toggleMobileMenu() {
        const menu = document.getElementById('mobile-menu');
        const btn = document.getElementById('btn-mobile-menu');
        const iconHamburger = document.getElementById('icon-hamburger');
        const iconClose = document.getElementById('icon-close');
        const isOpen = !menu.classList.contains('hidden');

        if (isOpen) {
            menu.classList.add('hidden');
            menu.setAttribute('aria-hidden', 'true');
            btn.setAttribute('aria-expanded', 'false');
            iconHamburger.classList.remove('hidden');
            iconClose.classList.add('hidden');
        } else {
            menu.classList.remove('hidden');
            menu.setAttribute('aria-hidden', 'false');
            btn.setAttribute('aria-expanded', 'true');
            iconHamburger.classList.add('hidden');
            iconClose.classList.remove('hidden');
        }
    }

    function closeMobileMenu() {
        const menu = document.getElementById('mobile-menu');
        const btn = document.getElementById('btn-mobile-menu');
        const iconHamburger = document.getElementById('icon-hamburger');
        const iconClose = document.getElementById('icon-close');
        if (menu) {
            menu.classList.add('hidden');
            menu.setAttribute('aria-hidden', 'true');
        }
        if (btn) btn.setAttribute('aria-expanded', 'false');
        if (iconHamburger) iconHamburger.classList.remove('hidden');
        if (iconClose) iconClose.classList.add('hidden');
    }

    // ===== Scroll-spy & Navbar Shadow =====
    document.addEventListener('DOMContentLoaded', () => {
        // Tambah shadow saat di-scroll
        const header = document.getElementById('main-header');
        const desktopNav = header.querySelector('.site-desktop-nav');
        const indicator = desktopNav.querySelector('.site-nav-indicator');
        const navTargets = desktopNav.querySelectorAll(':scope > a.site-nav-link');
        const activeTarget = () => desktopNav.querySelector(':scope > a.site-nav-link[aria-current]');
        const moveIndicator = (target) => {
            if (!target || !target.getClientRects().length) {
                indicator.style.opacity = '0';
                return;
            }
            const navRect = desktopNav.getBoundingClientRect();
            const targetRect = target.getBoundingClientRect();
            const iconRect = target.querySelector('svg')?.getBoundingClientRect();
            const center = iconRect ? iconRect.left + iconRect.width / 2 : targetRect.left + targetRect.width / 2;
            indicator.style.width = `${targetRect.width}px`;
            indicator.style.transform = `translateX(${center - navRect.left - targetRect.width / 2}px)`;
            indicator.style.opacity = '1';
        };
        const restoreIndicator = () => moveIndicator(activeTarget());

        navTargets.forEach(target => {
            target.addEventListener('click', () => moveIndicator(target));
        });
        window.addEventListener('resize', restoreIndicator);
        const navResizeObserver = new ResizeObserver(restoreIndicator);
        navResizeObserver.observe(desktopNav);
        navTargets.forEach(target => navResizeObserver.observe(target));
        document.fonts?.ready.then(restoreIndicator);
        restoreIndicator();
        desktopNav.dataset.indicatorReady = 'true';
        window.addEventListener('scroll', () => {
            header.classList.toggle('shadow-sm', window.scrollY > 10);
        }, { passive: true });

        // Scroll-spy: update nav active state
        const links = header.querySelectorAll('[data-nav-section]');
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (!entry.isIntersecting) return;
                links.forEach(link => {
                    if (link.dataset.navSection === entry.target.id) {
                        link.setAttribute('aria-current', 'location');
                    } else {
                        link.removeAttribute('aria-current');
                    }
                });
                restoreIndicator();
            });
        }, { rootMargin: '-20% 0px -60% 0px', threshold: 0 });

        links.forEach(link => {
            const section = document.getElementById(link.dataset.navSection);
            if (section) observer.observe(section);
        });
    });
</script>
