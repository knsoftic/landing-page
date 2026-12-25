<div @class(['btns', 'btns--stack' => $b['stack']])>
    @foreach ($b['items'] as $i => $item)
        <a class="btn btn--{{ $item['look'] }} btn--{{ $b['size'] }}" href="{{ $r->href($item['link']) }}" style="{{ $r->buttonStyle($b, $ground) }}"><span dir="auto" {!! $r->edit("items.{$i}.text", 'Button') !!}>{{ $item['text'] }}</span></a>
    @endforeach
</div>
