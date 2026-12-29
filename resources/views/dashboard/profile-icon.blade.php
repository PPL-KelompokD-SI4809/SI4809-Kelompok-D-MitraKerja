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
        @case('skills')
            <path d="m12 3 2.6 5.3 5.9.9-4.3 4.1 1 5.9-5.2-2.8-5.2 2.8 1-5.9-4.3-4.1 5.9-.9L12 3Z"/>
            @break
        @case('preferences')
            <path d="M4 7h7m4 0h5M4 17h4m4 0h8"/><circle cx="13" cy="7" r="2"/><circle cx="10" cy="17" r="2"/>
            @break
        @case('building')
            <path d="M3 21h18M6 21V5a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v16M10 21v-4h4v4M9 8h1m4 0h1m-6 4h1m4 0h1"/>
            @break
        @case('location')
            <path d="M19 10c0 5-7 10-7 10S5 15 5 10a7 7 0 1 1 14 0Z"/><circle cx="12" cy="10" r="2"/>
            @break
        @case('person')
            <circle cx="12" cy="8" r="3.5"/>
            <path d="M5 21v-2a7 7 0 0 1 14 0v2"/>
            @break
        @case('about')
            <rect x="4" y="5" width="16" height="14" rx="2"/><path d="M8 9h8m-8 3h8m-8 3h5"/>
            @break
        @case('certifications')
            <circle cx="12" cy="9" r="5"/><path d="m9 13-2 8 5-3 5 3-2-8"/>
            @break
        @case('projects')
            <path d="M3 7a2 2 0 0 1 2-2h4l2 2h8a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/><path d="M8 13h8m-8 3h5"/>
            @break
        @case('languages')
            <circle cx="12" cy="12" r="9"/><path d="M3 12h18m-9-9a15 15 0 0 1 0 18m0-18a15 15 0 0 0 0 18"/>
            @break
        @case('activities')
            <circle cx="9" cy="8" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m1-15a3 3 0 0 1 0 6m2 3a4 4 0 0 1 3 4v2"/>
            @break
        @case('chevron-down')
            <path d="m6 9 6 6 6-6"/>
            @break
        @case('chevron-up')
            <path d="m6 15 6-6 6 6"/>
            @break
    @endswitch
</svg>
