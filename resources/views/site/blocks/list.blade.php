<ul class="lst">
    @foreach ($b['items'] as $i => $item)
        <li><span class="lst__sign" style="color:{{ $r->accent($ground, $b['color']) }}"><x-site.icon :name="$b['icon']" size="20" /></span><span dir="auto" {!! $r->edit("items.{$i}.text", 'Point') !!}>{{ $item['text'] }}</span></li>
    @endforeach
</ul>
