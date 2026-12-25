@php $wait = ['new' => 'We have your order and will contact you soon.', 'confirmed' => 'Your order is confirmed. We are getting it ready.', 'sent' => 'Your order is on its way.', 'delivered' => 'Your order has arrived.', 'cancelled' => 'This order was cancelled.']; @endphp
<section class="sec sec--space-m">
    <div class="wrap wrap--s shop">
        <h1 class="h h--l">{{ $r->say('Thank you, :name', ['name' => $order->name]) }}</h1>
        <p><strong>{{ $r->say('Order') }} #{{ $order->number }}</strong><br>{{ $r->say($wait[$order->status]) }}</p>
        @if ($order->payment === 'transfer' && ! $order->paid_at && $order->status !== 'cancelled' && $r->shop['transfer'] !== '')
            <div class="shop__box">
                <h2 class="h h--s">{{ $r->say('Please send :amount to this account', ['amount' => $order->money($order->total)]) }}</h2>
                <p class="lines" dir="auto">{{ $r->shop['transfer'] }}</p>
                <p>{{ $r->say('Write order #:number in the message of the payment.', ['number' => $order->number]) }}</p>
            </div>
        @endif
        <ul class="lines-list">
            @foreach ($order->items as $item)
                <li>
                    <span class="good__picture">@if ($item->image)<img src="{{ App\Models\SiteImage::small($item->image) }}" alt="" width="84" height="84">@endif</span>
                    <div><strong dir="auto">{{ $item->name }}</strong>@if ($item->option)<small dir="auto">{{ $item->option }}</small>@endif<small>{{ $item->quantity }} × {{ $order->money($item->price) }}</small></div>
                    <span class="lines-list__price">{{ $order->money($item->total()) }}</span>
                </li>
            @endforeach
        </ul>
        @include('site.shop.sums', ['sums' => $order->only('subtotal', 'discount', 'delivery', 'total'), 'code' => $order->discount_code, 'show' => $order->money(...)])
        <p>{{ $r->say('Payment') }}: {{ $r->say(App\Models\Order::PAYMENTS[$order->payment]) }}@if ($order->paid_at), {{ $r->say('paid') }}@endif</p>
        @if ($r->shop['whatsapp'] !== '')
            <p><a class="btn btn--solid" style="{{ $r->buttonStyle(['color' => ''], $r->doc['theme']['background']) }}" href="{{ $r->whatsapp('Hello, this is about my order #'.$order->number.': '.url()->current()) }}" target="_blank" rel="noopener">{{ $r->say('Write to us on WhatsApp') }}</a></p>
        @endif
        <p>{{ $r->say('Keep this page. It always shows how far your order is.') }}</p>
    </div>
</section>
