@if ($cart->lines->isEmpty())
    <p>{{ $r->say('Your cart is empty.') }}</p>
    <p><a href="{{ $r->href('/shop') }}">{{ $r->say('Go to the shop') }}</a></p>
@else
    @if ($cart->changed)<p class="shop__message">{{ $r->say('We changed your cart, because not everything is there any more.') }}</p>@endif
    <ul class="lines-list">
        @foreach ($cart->lines as $i => $line)
            <li>
                <span class="good__picture">@if ($line['product']->image())<img src="{{ App\Models\SiteImage::small($line['product']->image()) }}" alt="" width="84" height="84">@endif</span>
                <div>
                    <a href="{{ $r->href('/shop/'.$line['product']->slug) }}" dir="auto"><strong>{{ $line['product']->name }}</strong></a>
                    @if ($line['choices'])<small dir="auto">{{ implode(' / ', $line['choices']) }}</small>@endif
                    <div class="amount">
                        <input type="number" min="1" max="99" value="{{ $line['quantity'] }}" inputmode="numeric" data-line="{{ $i }}" aria-label="{{ $r->say('Quantity') }}: {{ $line['product']->name }}">
                        <button type="button" class="plain" data-remove="{{ $i }}" data-quiet aria-label="{{ $r->say('Remove') }}: {{ $line['product']->name }}">{{ $r->say('Remove') }}</button>
                    </div>
                </div>
                <span class="lines-list__price">{{ $r->price($line['total']) }}</span>
            </li>
        @endforeach
    </ul>
    <div class="ask ask--code">
        <label for="code">{{ $r->say('Discount code') }}</label>
        <div><input id="code" type="text" value="{{ $cart->code?->code }}" autocomplete="off" autocapitalize="characters" maxlength="30"><button type="button" class="plain" data-code data-quiet>{{ $r->say('Use it') }}</button></div>
        @if ($cart->codeProblem)<p class="ask__problem">{{ $r->say($cart->codeProblem) }}</p>@endif
    </div>
    @include('site.shop.sums', ['sums' => ['subtotal' => $cart->subtotal, 'discount' => $cart->discount, 'delivery' => $cart->delivery, 'total' => $cart->total], 'code' => $cart->code?->code, 'show' => $r->price(...)])
    @if ($r->shop['free_from'] && $cart->delivery)
        <p>{{ $r->say('Delivery is free from :amount.', ['amount' => $r->price($r->shop['free_from'])]) }}</p>
    @endif
@endif
