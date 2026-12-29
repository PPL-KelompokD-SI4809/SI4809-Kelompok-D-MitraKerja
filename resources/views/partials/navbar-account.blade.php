@php
    $user = auth()->user();
    $accountRoute = match (true) {
        $user->isJobSeeker() => 'dashboard.job_seeker',
        $user->isEmployer() => ($employerWorkspace ?? false) ? 'employer.profile.edit' : 'dashboard.employer',
        $user->role === \App\Models\User::ROLE_ADMIN => 'admin.dashboard',
        default => 'account',
    };
    $desktop = $desktop ?? false;
    $hasProfileAvatar = $user->isJobSeeker() || $user->isEmployer();
@endphp
@if ($adminWorkspace ?? false)
    <span class="{{ $desktop ? 'flex h-full items-center gap-2 px-2' : 'flex items-center gap-2 px-4 py-2' }} text-sm font-medium text-slate-600">
        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-blue-100 text-[11px] font-bold text-[#0059D4]" aria-hidden="true">{{ Illuminate\Support\Str::upper(Illuminate\Support\Str::substr(trim($user->name), 0, 1)) }}</span>
        Admin
    </span>
@else
<a href="{{ route($accountRoute) }}" @if (request()->routeIs($accountRoute) || ($user->isJobSeeker() && request()->routeIs('jobseeker.profile.*'))) aria-current="page" @endif
   @class([
       'inline-flex items-center justify-center font-medium hover:text-[#0059D4] focus-visible:outline-2 focus-visible:-outline-offset-4 focus-visible:outline-[#0062E3]',
       'h-full min-w-16 flex-col gap-1.5 border-b-2 border-transparent px-2 pt-0.5 text-[13px] leading-none text-slate-600 aria-[current=page]:border-[#0B1A30] aria-[current=page]:text-[#0B1A30]' => $desktop,
       'gap-2 rounded-lg bg-blue-50 px-4 py-2 text-sm font-semibold text-[#0062E3] hover:bg-blue-100' => ! $desktop,
   ])>
    @if ($desktop || ($hasProfileAvatar && $user->profile_photo_path))
        <span class="grid size-6 shrink-0 place-items-center rounded-full bg-blue-100 text-[11px] font-bold text-[#0059D4]" aria-hidden="true">
            @if ($hasProfileAvatar)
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
@endif
<form action="{{ route('logout') }}" method="POST" data-confirm-title="Keluar dari akun?"
      data-confirm-message="Anda bisa masuk kembali kapan saja."
      data-confirm-label="Keluar" data-confirm-danger="false" @class([
    'border-l border-slate-200 pl-2' => $desktop,
])>
    @csrf
    <button type="submit" class="w-full cursor-pointer rounded-lg px-3 py-2 text-sm font-semibold text-slate-600 hover:bg-slate-100 hover:text-[#0B1A30]">Keluar</button>
</form>
