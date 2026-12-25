<li class="good">
    <a href="{{ $r->href('/shop/'.$product->slug) }}">
        <span class="good__picture">
            @if ($product->image())<img src="{{ App\Models\SiteImage::small($product->image()) }}" alt="" width="800" height="800" loading="lazy">@endif
            @if ($product->isSoldOut())<b class="good__tag">{{ $r->say('Sold out') }}</b>@elseif ($product->percentOff())<b class="good__tag">−{{ $product->percentOff() }}%</b>@endif
        </span>
        <span class="good__name" dir="auto">{{ $product->name }}</span>
        <span class="good__price">{{ $r->price($product->price) }} @if ($product->percentOff())<s>{{ $r->price($product->old_price) }}</s>@endif</span>
    </a>
</li>
