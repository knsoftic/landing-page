@if ($r->shop)
    <a class="top__cart" href="{{ $r->href('/cart') }}" aria-label="{{ $r->say('Cart') }}" data-quiet><x-site.icon name="cart" size="25" /><span data-cart-count hidden></span></a>
@endif
