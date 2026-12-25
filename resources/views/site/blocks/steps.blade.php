<ol class="steps">
    @foreach ($b['items'] as $i => $item)
        <li>
            <span class="steps__sign" style="color:{{ $r->accent($ground, $b['color']) }}" aria-hidden="true">{{ $i + 1 }}</span>
            <div>
                <strong dir="auto" {!! $r->edit("items.{$i}.title", 'Title') !!}>{{ $item['title'] }}</strong>
                @if ($item['text'] !== '' || $r->editing)<p class="lines" dir="auto" {!! $r->edit("items.{$i}.text", 'What happens here') !!}>{{ $item['text'] }}</p>@endif
            </div>
        </li>
    @endforeach
</ol>
