@if ($player = $r::player($b['url']))
    <iframe class="vid" src="{{ $player }}" title="{{ $b['title'] ?: 'Video' }}" loading="lazy" allowfullscreen allow="fullscreen; picture-in-picture; encrypted-media" referrerpolicy="strict-origin-when-cross-origin"></iframe>
@elseif ($r->editing)
    <div class="edit-empty ratio-16-9">Add a YouTube or Vimeo link</div>
@endif
