@props(['still' => false])
@php($name = is_string(request('name')) && preg_match('/^[a-z0-9-]{3,30}$/', request('name')) ? request('name') : 'yourname')
{{-- Real designs that pass behind the glass. Only for the eye: the designs are listed further down on the home page. --}}
<div {{ $attributes->class(['passing', 'passing--still' => $still]) }} aria-hidden="true">
    <div class="passing__row">
        @foreach ($still ? [1] : [1, 2] as $round)
            @foreach (['fashion', 'gadgets', 'beauty', 'reel', 'living', 'photographer', 'food', 'advisor'] as $key)
                <div class="pane">
                    <p class="pane__bar"><span><b data-your-name>{{ $name }}</b>.{{ config('sites.root_domain') }}</span></p>
                    <img src="/img/home/{{ $key }}.webp" alt="" width="1080" height="792" decoding="async" @if ($round === 1 && $loop->index < 3) fetchpriority="high" @endif>
                </div>
            @endforeach
        @endforeach
    </div>
</div>
