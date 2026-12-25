@php $ground = $r->ground($f, $r->doc['theme']['background']); @endphp
<footer class="end end--{{ $f['layout'] }}" {!! $r->mark(['id' => 'footer'], 'footer') !!} style="{{ $r->box($f, $ground) }}">
    <div class="wrap">
        <div class="end__cols">
            <div class="end__about">
                @if ($f['name'] !== '' || $r->editing)<p class="end__name" dir="auto" {!! $r->edit('name', 'Your name') !!}>{{ $f['name'] }}</p>@endif
                @if ($f['about'] !== '' || $r->editing)<p class="lines" dir="auto" {!! $r->edit('about', 'A few words about you') !!}>{{ $f['about'] }}</p>@endif
            </div>
            @if ($f['links'])
                <nav class="end__links" aria-label="Footer">
                    @foreach ($f['links'] as $link)
                        @if ($link['text'] !== '')<a href="{{ $r->href($link['link']) }}">{{ $link['text'] }}</a>@endif
                    @endforeach
                </nav>
            @endif
            @if ($f['social'])<x-site.social :items="$f['social']" :r="$r" />@endif
        </div>
        @if ($f['copyright'] !== '' || $r->editing)<p class="end__last" dir="auto" {!! $r->edit('copyright', 'Last line') !!}>{{ $f['copyright'] }}</p>@endif
    </div>
</footer>
