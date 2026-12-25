@php
    $rows = array_filter([
        'phone' => $b['phone'], 'whatsapp' => $b['whatsapp'], 'email' => $b['email'], 'pin' => $b['address'], 'clock' => $b['hours'],
    ], fn ($value) => $value !== '');
@endphp
@if ($rows)
    <ul class="con">
        @foreach ($rows as $icon => $value)
            <li>
                <span style="color:{{ $r->accent($ground) }}"><x-site.icon :name="$icon" size="22" /></span>
                @switch($icon)
                    @case('phone')<a href="{{ $r->phone($value) }}">{{ $value }}</a>@break
                    @case('whatsapp')<a href="https://wa.me/{{ $r::digits($value) }}" target="_blank" rel="noopener">WhatsApp: {{ $value }}</a>@break
                    @case('email')<a href="{{ App\Builder\Link::clean($value) ?: '#' }}">{{ $value }}</a>@break
                    @default<span class="lines" dir="auto">{{ $value }}</span>
                @endswitch
            </li>
        @endforeach
    </ul>
@elseif ($r->editing)
    <div class="edit-empty">Add your phone, WhatsApp, email or address</div>
@endif
