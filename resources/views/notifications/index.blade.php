@extends('layouts.app')

@section('title', 'Notifikasi - MitraKerja')

@section('content')
<div data-notification-inbox class="text-[#0B1A30]">
    <div class="mx-auto max-w-5xl px-4 py-6 sm:px-6 sm:py-8 lg:px-8 lg:pb-12">
        <a href="{{ route($backRoute) }}" class="inline-flex min-h-10 items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-4">
            @include('partials.chevron-left') {{ $backLabel }}
        </a>

        <header class="mt-3 mb-5 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">{{ $title }}</h1>
                <p class="mt-2 text-sm text-slate-600" data-inbox-unread aria-live="polite">{{ $unreadCount }} belum dibaca</p>
            </div>
            <form method="POST" action="{{ route('notifications.read-all') }}" data-mark-all-form @if (! $unreadCount) hidden @endif>
                @csrf
                @method('PATCH')
                <button type="submit" class="min-h-11 cursor-pointer rounded-xl border border-blue-200 bg-white px-4 py-2 text-sm font-semibold text-[#0059D4] transition-colors hover:bg-blue-50 focus-visible:outline-2 focus-visible:outline-offset-2">Tandai semua dibaca</button>
            </form>
        </header>

        <section class="overflow-hidden rounded-2xl border border-[#D9E5F7] bg-white" aria-label="Daftar notifikasi">
            <nav aria-label="Filter notifikasi" class="flex gap-1.5 border-b border-[#E4ECF8] p-3 sm:px-5">
                <a href="{{ route($inboxRoute) }}" @unless ($unreadOnly) aria-current="page" @endunless
                   class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-[#F2F7FF] hover:text-[#0059D4] focus-visible:outline-2 focus-visible:outline-[#0059D4] aria-[current=page]:bg-[#E7F0FF] aria-[current=page]:text-[#0059D4]">Semua</a>
                <a href="{{ route($inboxRoute, ['filter' => 'unread']) }}" @if ($unreadOnly) aria-current="page" @endif
                   class="inline-flex min-h-10 items-center rounded-lg px-3 text-sm font-semibold text-slate-600 transition-colors hover:bg-[#F2F7FF] hover:text-[#0059D4] focus-visible:outline-2 focus-visible:outline-[#0059D4] aria-[current=page]:bg-[#E7F0FF] aria-[current=page]:text-[#0059D4]">Belum dibaca</a>
            </nav>

            @if ($notifications->isEmpty())
                <div class="px-5 py-12 text-center sm:px-7">
                    <span class="mx-auto grid size-12 place-items-center rounded-xl bg-[#E7F0FF] text-[#0059D4]" aria-hidden="true">
                        @include('dashboard.profile-icon', ['icon' => 'about'])
                    </span>
                    <h2 class="mt-4 font-semibold">{{ $unreadOnly ? 'Tidak ada notifikasi yang belum dibaca' : 'Belum ada notifikasi' }}</h2>
                    @unless ($unreadOnly)
                        <p class="mt-1 text-sm text-slate-600">Pembaruan lowongan dan lamaran akan muncul di sini.</p>
                    @endunless
                </div>
            @else
                <ul class="divide-y divide-[#E4ECF8]">
                    @foreach ($notifications as $notification)
                        @php
                            $data = $notification->data;
                            $action = match ($data['target']) {
                                'application' => 'Lihat lamaran',
                                'candidates' => 'Lihat kandidat',
                                default => 'Lihat lowongan',
                            };
                            $color = match ($data['tone']) {
                                'success' => 'bg-emerald-50 text-emerald-800',
                                'warning' => 'bg-amber-100 text-amber-900',
                                'danger' => 'bg-red-50 text-red-800',
                                default => 'bg-[#E7F0FF] text-[#0059D4]',
                            };
                        @endphp
                        <li @class(['flex flex-wrap items-center justify-between gap-x-5 gap-y-3 px-5 py-4 sm:px-6', 'bg-[#F5F9FF]' => $notification->unread()])>
                            <div class="flex min-w-0 flex-1 items-start gap-3">
                                <span class="relative grid size-10 shrink-0 place-items-center rounded-xl {{ $color }}" aria-hidden="true">
                                    @include('dashboard.profile-icon', ['icon' => $data['icon']])
                                    @if ($notification->unread())
                                        <span class="absolute -top-0.5 -right-0.5 size-2.5 rounded-full bg-[#0059D4] ring-2 ring-white"></span>
                                    @endif
                                </span>
                                <div class="min-w-0 [overflow-wrap:anywhere]">
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1">
                                        <h2 class="font-bold">{{ $data['title'] }}</h2>
                                        @if ($notification->unread())<span class="sr-only">Belum dibaca</span>@endif
                                        @if ($data['status'])
                                            <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $color }}">{{ $data['status'] }}</span>
                                        @endif
                                    </div>
                                    <p class="mt-1 text-sm font-semibold text-slate-700">{{ $data['position'] }}</p>
                                    @if (filled($data['message']))
                                        <p class="mt-1 line-clamp-2 text-sm leading-relaxed text-slate-600">{{ $data['message'] }}</p>
                                    @endif
                                    <p class="mt-2 text-xs text-slate-600">@include('jobseeker.applications.time', ['timestamp' => $notification->created_at])</p>
                                </div>
                            </div>
                            <form method="POST" action="{{ route('notifications.open', $notification->id) }}">
                                @csrf
                                <button type="submit" aria-label="{{ $action }} {{ $data['position'] }}"
                                        class="inline-flex min-h-10 cursor-pointer items-center rounded-sm text-sm font-semibold text-[#0059D4] link-hover focus-visible:outline-2 focus-visible:outline-offset-2">
                                    {{ $action }} @include('partials.chevron-right')
                                </button>
                            </form>
                        </li>
                    @endforeach
                </ul>
            @endif
            @if ($notifications->hasPages())
                <div class="border-t border-[#E4ECF8] px-5 py-4 sm:px-6">{{ $notifications->links() }}</div>
            @endif
        </section>
    </div>
</div>
@endsection
