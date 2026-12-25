@if ($b['until'])
    @php $over = strtotime($b['until']) <= now()->timestamp; @endphp
    <div class="count" role="timer" data-until="{{ $b['until'] }}" style="{{ $r->style(['color' => $r->css($b['color'])]) }}">
        @foreach ($r::left($b['until']) as $unit => $value)
            <div @if ($over) hidden @endif><strong data-unit="{{ $unit }}">{{ sprintf('%02d', $value) }}</strong><span>{{ $unit }}</span></div>
        @endforeach
        <p dir="auto" @unless ($over) hidden @endunless>{{ $b['done'] }}</p>
    </div>
@elseif ($r->editing)
    <div class="edit-empty">Choose the date and time in the panel</div>
@endif
