<ul class="nums">
    @foreach ($b['items'] as $i => $item)
        <li>
            <strong dir="auto" style="color:{{ $r->accent($ground, $b['color']) }}" {!! $r->edit("items.{$i}.value", '0') !!}>{{ $item['value'] }}</strong>
            <span dir="auto" {!! $r->edit("items.{$i}.label", 'What you count') !!}>{{ $item['label'] }}</span>
        </li>
    @endforeach
</ul>
