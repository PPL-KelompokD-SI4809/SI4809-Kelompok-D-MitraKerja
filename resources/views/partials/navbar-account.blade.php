@php
    $user = auth()->user();
    $accountRoute = $user->isJobSeeker() ? 'dashboard.job_seeker' : ($user->isEmployer() ? 'dashboard.employer' : ($user->role === \App\Models\User::ROLE_ADMIN ? 'admin.dashboard' : 'account'));
    $desktop = $desktop ?? false;
@endphp
<a href="{{ route($accountRoute) }}" @if (request()->routeIs($accountRoute) || ($user->isJobSeeker() && request()->routeIs('jobseeker.profile.*'))) aria-current="page" @endif
   @class([
       'inline-flex items-center justify-center font-medium hover:text-[#0059D4] focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[#0062E3]',
       'h-full min-w-16 flex-col gap-1.5 border-b-2 border-transparent px-2 pt-0.5 text-[13px] leading-none text-slate-600 aria-[current=page]:border-[#0B1A30] aria-[current=page]:text-[#0B1A30]' => $desktop,
       'gap-2 rounded-lg bg-blue-50 px-4 py-2 text-sm font-semibold text-[#0062E3] hover:bg-blue-100' => ! $desktop,
   ])>
    @if ($desktop || ($user->isJobSeeker() && $user->profile_photo_path))
        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-blue-100 text-[11px] font-bold text-[#0059D4]" aria-hidden="true">
            @if ($user->isJobSeeker())
                @include('profile.avatar-image', ['initials' => Illuminate\Support\Str::upper(Illuminate\Support\Str::substr(trim($user->name), 0, 1))])
            @else
                {{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}
            @endif
        </span>
    @else
        <svg class="size-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" aria-hidden="true">
            <circle cx="12" cy="8" r="3.5"/><path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
        </svg>
    @endif
    {{ $user->role === \App\Models\User::ROLE_ADMIN ? 'Dashboard' : 'Profil' }}
</a>
<form action="{{ route('logout') }}" method="POST" @class([
    'border-l border-slate-200 pl-2' => $desktop,
    'lg:hidden' => $logoutInMore ?? false,
])>
    @csrf
    <button type="submit" class="w-full cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1A30]">Keluar</button>
</form>
