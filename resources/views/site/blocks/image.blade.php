@if ($b['src'])
    <figure class="pic" style="width:{{ $b['width'] }}%">
        @if ($b['link'])<a href="{{ $r->href($b['link']) }}">@endif
        <img @class(['ratio-'.$b['ratio'] => $b['ratio'], 'corners-'.$b['corners'] => $b['corners']]) src="{{ $b['src'] }}" srcset="{{ $r->srcset($b['src']) }}" sizes="(min-width: 768px) 60vw, 100vw" alt="{{ $b['alt'] }}" loading="lazy">
        @if ($b['link'])</a>@endif
        @if ($b['caption'] !== '')<figcaption dir="auto">{{ $b['caption'] }}</figcaption>@endif
    </figure>
@elseif ($r->editing)
    <div @class(['edit-empty', 'ratio-'.($b['ratio'] ?: '4-3'), 'corners-'.$b['corners'] => $b['corners']]) style="width:{{ $b['width'] }}%">Choose a picture</div>
@endif
