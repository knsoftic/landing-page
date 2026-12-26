@php $button = $r->buttonStyle(['color' => ''], $r->doc['theme']['background']); @endphp
<section class="sec sec--space-m">
    <div class="wrap shop">
        <nav class="crumbs" aria-label="{{ $r->say('Shop') }}">
            <a href="{{ $r->href('/shop') }}">{{ $r->say('Shop') }}</a>
            @if ($product->category)<a href="{{ $r->href('/shop?category='.$product->category->slug) }}" dir="auto">{{ $product->category->name }}</a>@endif
        </nav>
        <div class="product">
            <div class="product__pictures">
                @if ($product->images)
                    <img class="product__large" src="{{ $product->images[0] }}" srcset="{{ $r->srcset($product->images[0]) }}" sizes="(min-width: 768px) 50vw, 100vw" alt="{{ $product->name }}" width="1000" height="1000">
                @else
                    <span class="product__large good__picture"></span>
                @endif
                @if (count($product->images) > 1)
                    <div class="product__small">
                        @foreach ($product->images as $i => $image)
                            <button type="button" data-picture="{{ $image }}" data-srcset="{{ $r->srcset($image) }}" aria-label="{{ $r->say('Picture') }} {{ $i + 1 }}" aria-pressed="{{ $i ? 'false' : 'true' }}" data-quiet><img src="{{ App\Models\SiteImage::small($image) }}" alt="" width="90" height="90"></button>
                        @endforeach
                    </div>
                @endif
            </div>
            <div class="product__text" data-product="{{ $product->id }}" data-name="{{ $product->name }}" data-price="{{ $product->price }}">
                <h1 class="h h--l" dir="auto">{{ $product->name }}</h1>
                <p class="product__price">{{ $r->price($product->price) }} @if ($product->percentOff())<s>{{ $r->price($product->old_price) }}</s> <b class="good__tag">−{{ $product->percentOff() }}%</b>@endif</p>
                @if ($product->isSoldOut())
                    <p><strong>{{ $r->say('Sold out') }}</strong></p>
                @else
                    @foreach ($product->options as $i => $option)
                        <fieldset class="picks">
                            <legend dir="auto">{{ $option['name'] }}</legend>
                            @foreach ($option['values'] as $value)
                                <label><input type="radio" name="option-{{ $i }}" value="{{ $value }}" @checked($loop->count === 1)><span dir="auto">{{ $value }}</span></label>
                            @endforeach
                        </fieldset>
                    @endforeach
                    <div class="amount">
                        <label for="quantity">{{ $r->say('Quantity') }}</label>
                        <input id="quantity" type="number" min="1" max="{{ min(99, $product->stock ?? 99) }}" value="1" inputmode="numeric">
                        @if ($product->stock !== null && $product->stock <= 5)<span>{{ $r->say('Only :count left', ['count' => $product->stock]) }}</span>@endif
                    </div>
                    <div class="btns">
                        <button type="button" class="btn btn--solid btn--l" style="{{ $button }}" data-add data-quiet>{{ $r->say('Add to cart') }}</button>
                        <button type="button" class="btn btn--line btn--l" style="{{ $button }}" data-buy data-quiet>{{ $r->say('Buy now') }}</button>
                    </div>
                    <p class="shop__message" role="status" data-message
                        data-choose="{{ $r->say('Please choose first:') }}" data-added="{{ $r->say('It is in your cart.') }}" hidden></p>
                    <p data-to-cart hidden><a href="{{ $r->href('/cart') }}">{{ $r->say('Go to the cart') }}</a></p>
                    <noscript><p>{{ $r->say('Please switch on JavaScript to order.') }}</p></noscript>
                @endif
                @if ($product->description)<p class="lines" dir="auto">{{ $product->description }}</p>@endif
                @if ($r->shop['note'] !== '')<p class="lines shop__note" dir="auto">{{ $r->shop['note'] }}</p>@endif
                @if ($r->shop['whatsapp'] !== '')
                    <p><a class="with-icon" href="{{ $r->whatsapp(App\Store\Storefront::question($product, url()->current())) }}" target="_blank" rel="noopener"><x-site.icon name="whatsapp" size="22" />{{ $r->say('Ask on WhatsApp') }}</a></p>
                @endif
            </div>
        </div>
    </div>
</section>
@if ($others->isNotEmpty())
    <section class="sec sec--space-m">
        <div class="wrap shop">
            <h2 class="h h--m">{{ $r->say('You may also like') }}</h2>
            <ul class="goods goods--4">
                @foreach ($others as $product)
                    @include('site.shop.card')
                @endforeach
            </ul>
        </div>
    </section>
@endif
