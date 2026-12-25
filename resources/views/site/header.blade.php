@php
    $ground = $r->ground($h, $r->doc['theme']['background']);
    $links = array_filter($h['links'], fn ($link) => $link['text'] !== '');
@endphp
<header @class(['top', 'top--'.$h['layout'], 'top--sticky' => $h['sticky'], 'top--line' => $h['line']]) {!! $r->mark(['id' => 'header'], 'header') !!} style="{{ $r->box(['background' => $h['background'] ?: '$background'] + $h, $ground) }}">
    <div class="wrap top__row">
        <a class="top__logo" href="{{ $r->href('/') }}">
            @if ($h['logo'])
                <img src="{{ App\Models\SiteImage::small($h['logo']) }}" alt="{{ $h['name'] ?: $r->name() }}">
            @else
                <span dir="auto" {!! $r->edit('name', 'Your name') !!}>{{ $h['name'] }}</span>
            @endif
        </a>
        @if ($links || $h['buttonText'] !== '')
            <nav class="top__nav" aria-label="Main">
                @foreach ($links as $link)
                    <a href="{{ $r->href($link['link']) }}" @if ($r->isCurrent($link['link'])) aria-current="page" @endif>{{ $link['text'] }}</a>
                @endforeach
                @if ($h['buttonText'] !== '')
                    <a class="btn btn--solid btn--s" href="{{ $r->href($h['buttonLink']) }}" style="{{ $r->buttonStyle(['color' => ''], $ground) }}">{{ $h['buttonText'] }}</a>
                @endif
            </nav>
            <details class="top__menu">
                <summary aria-label="Menu"><svg viewBox="0 0 24 24" width="26" height="26" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16" /></svg></summary>
                <nav aria-label="Main">
                    @foreach ($links as $link)
                        <a href="{{ $r->href($link['link']) }}" @if ($r->isCurrent($link['link'])) aria-current="page" @endif>{{ $link['text'] }}</a>
                    @endforeach
                    @if ($h['buttonText'] !== '')
                        <a class="btn btn--solid" href="{{ $r->href($h['buttonLink']) }}" style="{{ $r->buttonStyle(['color' => ''], $ground) }}">{{ $h['buttonText'] }}</a>
                    @endif
                </nav>
            </details>
        @endif
    </div>
</header>
