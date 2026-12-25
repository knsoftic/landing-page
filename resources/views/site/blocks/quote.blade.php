<figure class="rev">
    @if ($b['stars'])
        <div class="rev__stars" role="img" aria-label="{{ $b['stars'] }} of 5 stars" style="color:{{ $r->accent($ground) }}">@for ($i = 0; $i < $b['stars']; $i++)<x-site.icon name="star" size="18" fill />@endfor</div>
    @endif
    <blockquote class="lines" dir="auto" {!! $r->edit('text', 'What they said') !!}>{{ $b['text'] }}</blockquote>
    <figcaption>
        @if ($b['src'])<img src="{{ App\Models\SiteImage::small($b['src']) }}" alt="" loading="lazy">@endif
        <span><strong dir="auto" {!! $r->edit('name', 'Name') !!}>{{ $b['name'] }}</strong>@if ($b['role'] !== '')<small dir="auto">{{ $b['role'] }}</small>@endif</span>
    </figcaption>
</figure>
