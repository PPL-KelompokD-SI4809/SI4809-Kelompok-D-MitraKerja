<svg class="size-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75"
     stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
    @switch($icon)
        @case('cv')
            <path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9Zm0 0v6h6M8 13h8m-8 4h8"/>
            @break
        @case('education')
            <path d="m2 9 10-5 10 5-10 5-10-5Zm4 2v5c3 3 9 3 12 0v-5m4-2v6"/>
            @break
        @case('experience')
            <rect x="3" y="7" width="18" height="13" rx="2"/>
            <path d="M8 7V5a1 1 0 0 1 1-1h6a1 1 0 0 1 1 1v2M3 12a21 21 0 0 0 18 0m-9 1v2"/>
            @break
        @case('edit')
            <path d="m13.5 6.5 4 4M4 20l4.6-.9L20 7.7a1.8 1.8 0 0 0 0-2.6l-1.1-1.1a1.8 1.8 0 0 0-2.6 0L4.9 15.4 4 20Z"/>
            @break
        @case('add')
            <path d="M12 5v14M5 12h14"/>
            @break
    @endswitch
</svg>
