@props(['label'])

<div {{ $attributes->class('grid gap-x-5 gap-y-1 py-3 first:pt-0 last:pb-0 sm:grid-cols-[minmax(9rem,1fr)_minmax(0,2fr)] sm:items-baseline') }}>
    <dt class="text-sm text-slate-600">{{ $label }}</dt>
    <dd class="min-w-0 text-sm font-semibold leading-relaxed [overflow-wrap:anywhere]">{{ $slot }}</dd>
</div>
