@php $products = $r->products($b['category'], $b['count']); @endphp
@if ($products->isNotEmpty())
    <ul class="goods goods--{{ $b['columns'] }}">
        @foreach ($products as $product)
            @include('site.shop.card')
        @endforeach
    </ul>
@elseif ($r->editing)
    <div class="edit-empty">Your products appear here. Add them under My services, Store.</div>
@endif
