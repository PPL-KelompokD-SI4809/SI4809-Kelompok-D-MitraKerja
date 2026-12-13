@php
    $meta = \App\Models\JobVacancy::statusMeta($status);
@endphp

<span class="inline-block max-w-full rounded-full px-3 py-1 text-xs font-semibold break-words {{ $meta['badge_class'] }}">{{ $meta['label'] }}</span>
