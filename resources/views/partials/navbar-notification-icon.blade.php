<span class="relative" data-nav-icon>
    @include('partials.navbar-icon', ['path' => $iconPath])
    <span data-notification-badge="{{ $countKey }}" aria-hidden="true" @if (! $count) hidden @endif
          class="absolute -top-1 left-4 inline-flex h-4 min-w-4 items-center justify-center rounded-full bg-[#C32131] px-1 text-[10px] font-bold leading-none tabular-nums text-white ring-2 ring-white">{{ $count }}</span>
</span>
<span class="sr-only" data-notification-description="{{ $countLabel }}">{{ $count ? '('.$count.' '.$countLabel.')' : '' }}</span>
