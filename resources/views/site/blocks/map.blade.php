@if ($b['address'] !== '')
    <iframe class="map map--{{ $b['height'] }}" src="https://www.google.com/maps?q={{ urlencode($b['address']) }}&amp;output=embed" title="Map: {{ $b['address'] }}" loading="lazy"></iframe>
@elseif ($r->editing)
    <div class="edit-empty ratio-16-9">Add an address for the map</div>
@endif
