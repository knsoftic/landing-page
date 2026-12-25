@props(['address', 'state', 'label', 'meta'])
<li class="card service">
    <div class="request__head">
        <h3 class="address">{{ $address }}</h3>
        <span class="badge badge--{{ $state }}">{{ $label }}</span>
    </div>
    <p class="request__meta">Website with page builder · {{ $meta }}</p>
    {{ $slot }}
</li>
