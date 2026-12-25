@if ($b['file'])
    @php [$width, $height] = $b['ratio'] ? explode('-', $b['ratio']) : App\Models\SiteVideo::size($b['file']); @endphp
    <div @class(['film', 'film--glow' => $b['glow']]) style="--w:{{ $width }};--h:{{ $height }};{{ $b['glow'] ? 'color:'.$r->accent($ground) : '' }}" @if ($b['auto'] && ! $r->editing) data-film @endif>
        <video src="{{ $b['file'] }}" poster="{{ App\Models\SiteVideo::poster($b['file']) }}" playsinline preload="metadata" aria-label="{{ $b['title'] ?: __('Video') }}" @if ($b['auto']) autoplay muted loop @elseif (! $r->editing) controls @endif></video>
        @if ($b['auto'])
            <div class="film__keys">
                <button type="button" data-quiet data-film-sound aria-label="{{ __('Sound') }}" aria-pressed="false" hidden><x-site.icon name="mute" :size="20" /><x-site.icon name="sound" :size="20" /></button>
                <button type="button" data-quiet data-film-play aria-label="{{ __('Play') }}" aria-pressed="true"><x-site.icon name="play" :size="20" /><x-site.icon name="pause" :size="20" /></button>
            </div>
        @endif
    </div>
@elseif ($player = $r::player($b['url']))
    <iframe class="vid" src="{{ $player }}" title="{{ $b['title'] ?: 'Video' }}" loading="lazy" allowfullscreen allow="fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin"></iframe>
@elseif ($r->editing)
    <div class="edit-empty ratio-16-9">Choose a video</div>
@endif
