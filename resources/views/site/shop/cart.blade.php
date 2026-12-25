@php
    $button = $r->buttonStyle(['color' => ''], $r->doc['theme']['background']);
    $payments = $r->payments();
@endphp
<section class="sec sec--space-m">
    <div class="wrap shop" data-cart data-problem="{{ $r->say('That did not work. Please check your connection and try again.') }}" data-preview="{{ $r->say('You can order on the published website.') }}">
        <h1 class="h h--l">{{ $r->say('Cart') }}</h1>
        <noscript><p>{{ $r->say('Please switch on JavaScript to order.') }}</p></noscript>
        <p class="shop__message" role="alert" data-message hidden></p>
        <div class="cart">
            <div data-lines aria-live="polite"><p>{{ $r->say('One moment…') }}</p></div>
            <div class="cart__form" data-checkout role="form" aria-labelledby="checkout-title" hidden>
                <h2 class="h h--m" id="checkout-title">{{ $r->say('Where should it go?') }}</h2>
                @foreach ([
                    'name' => ['Your name', 'text', 'name', true], 'phone' => ['Phone number', 'tel', 'tel', true], 'email' => ['Email', 'email', 'email', false],
                    'address' => ['Address', 'text', 'street-address', true], 'city' => ['City', 'text', 'address-level2', true], 'note' => ['Note for us', 'text', 'off', false],
                ] as $key => [$label, $type, $fill, $needed])
                    <div class="ask">
                        <label for="order-{{ $key }}">{{ $r->say($label) }} @unless ($needed)<small>({{ $r->say('optional') }})</small>@endunless</label>
                        <input id="order-{{ $key }}" name="{{ $key }}" type="{{ $type }}" autocomplete="{{ $fill }}" dir="auto" maxlength="{{ $key === 'note' ? 500 : ($key === 'address' ? 300 : 80) }}" @required($needed) aria-describedby="problem-{{ $key }}">
                        <p class="ask__problem" id="problem-{{ $key }}" data-problem-for="{{ $key }}" hidden></p>
                    </div>
                @endforeach
                <div class="ask ask--trap" aria-hidden="true"><label for="order-website">Website</label><input id="order-website" name="website" tabindex="-1" autocomplete="off"></div>
                <fieldset class="picks picks--rows">
                    <legend>{{ $r->say('How do you want to pay?') }}</legend>
                    @foreach ($payments as $key => $label)
                        <label><input type="radio" name="payment" value="{{ $key }}" @checked($loop->first)><span>{{ $r->say($label) }}</span></label>
                    @endforeach
                    <p class="ask__problem" data-problem-for="payment" hidden></p>
                </fieldset>
                @if ($payments)
                    <button type="button" class="btn btn--solid btn--l btn--wide" style="{{ $button }}" data-order data-quiet>{{ $r->say('Place the order') }} <span data-total></span></button>
                @else
                    <p>{{ $r->say('This shop does not take orders at the moment.') }}</p>
                @endif
            </div>
        </div>
    </div>
</section>
