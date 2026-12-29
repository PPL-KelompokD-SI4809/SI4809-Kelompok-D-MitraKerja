@php
    $heading = $entry[$headingField] ?? null;
    $heading = is_scalar($heading) ? ($fields[$headingField]['options'][$heading] ?? $heading) : null;
@endphp

<li class="py-2 last:pb-0">
    @if (filled($heading))
        <p class="font-semibold [overflow-wrap:anywhere]">{{ $heading }}</p>
    @endif
    <dl class="mt-1 grid gap-x-4 gap-y-2 xl:grid-cols-2 empty:hidden">
        @foreach ($fields as $field => $definition)
            @continue($field === $headingField)
            @php
                $value = $entry[$field] ?? null;
                $type = $definition[1] ?? 'text';
                if ($type === 'skills' && is_array($value)) {
                    $value = implode(', ', array_filter($value, 'is_string'));
                }
                if ($field === 'ended_month' && blank($value) && filled($entry['started_month'] ?? null)) {
                    $value = 'Masih berlangsung';
                }
            @endphp
            @continue(! is_scalar($value) || blank($value))
            @php
                $value = $definition['options'][$value] ?? (string) $value;
                if ($type === 'month' && preg_match('/^\d{4}-(0[1-9]|1[0-2])$/D', $value)) {
                    $value = \Illuminate\Support\Carbon::createFromFormat('!Y-m', $value)->locale('id')->isoFormat('MMMM YYYY');
                }
                $isWebLink = $type === 'url' && preg_match('~^https?://~i', $value);
            @endphp
            <div @class(['min-w-0', 'xl:col-span-full' => in_array($type, ['textarea', 'url', 'skills'], true)])>
                <dt class="text-xs text-slate-600">{{ $definition[0] }}</dt>
                <dd class="mt-0.5 leading-relaxed whitespace-pre-wrap [overflow-wrap:anywhere]">@if ($isWebLink)<a href="{{ $value }}" target="_blank" rel="noopener noreferrer" class="font-medium text-[#0059D4] hover:text-[#00449F] focus-visible:outline-2 focus-visible:outline-offset-2">{{ $value }}</a>@else{{ $value }}@endif</dd>
            </div>
        @endforeach
    </dl>
</li>
