@php($localTime = $timestamp->copy()->setTimezone('Asia/Jakarta')->locale('id'))
<time datetime="{{ $localTime->toIso8601String() }}">{{ $localTime->isoFormat('D MMM YYYY, HH:mm') }} WIB</time>
