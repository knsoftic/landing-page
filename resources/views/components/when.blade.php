@props(['time', 'none' => 'Never', 'short' => false])
@php($local = $time ? Illuminate\Support\Carbon::parse($time, 'UTC')->timezone(config('sites.time_zone')) : null)
@if ($local)<time datetime="{{ $local->toIso8601String() }}" title="{{ $local->format('l, j F Y, H:i:s') }}">{{ $short ? $local->diffForHumans() : $local->format($local->isCurrentYear() ? 'j M, H:i' : 'j M Y, H:i') }}</time>@else<span class="quiet">{{ $none }}</span>@endif
