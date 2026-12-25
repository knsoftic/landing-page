@php
    use App\Models\Order;
    use App\Models\SiteImage;

    $next = ['new' => ['confirmed', 'Confirm order'], 'confirmed' => ['sent', 'Mark as sent'], 'sent' => ['delivered', 'Mark as delivered']][$order->status] ?? null;
    $time = fn ($moment) => $moment->timezone(config('sites.time_zone'))->format('j F Y, H:i');
    $page = $site->url().'/order/'.$order->token;
@endphp
<x-layout :title="'Order #'.$order->number" panel>
    <x-site-head :site="$site" :title="'Order #'.$order->number"><a class="button button--quiet" href="{{ route('store.orders.index', $site) }}">All orders</a></x-site-head>
    <div class="stack stack--page">
        <section class="card chart-card" aria-label="Status">
            <div class="request__head">
                <p><x-order-badge :order="$order" /> <span class="quiet">Ordered on {{ $time($order->created_at) }}</span></p>
                <span class="badge badge--{{ $order->paid_at ? 'approved' : 'pending' }}">{{ $order->paid_at ? 'Paid' : 'Not paid' }}</span>
            </div>
            <div class="request__actions">
                @if ($next)
                    <form method="post" action="{{ route('store.orders.update', [$site, $order]) }}">@csrf @method('put')<input type="hidden" name="status" value="{{ $next[0] }}"><button class="button" type="submit">{{ $next[1] }}</button></form>
                @endif
                <form method="post" action="{{ route('store.orders.update', [$site, $order]) }}">@csrf @method('put')<input type="hidden" name="paid" value="{{ $order->paid_at ? 0 : 1 }}"><button class="button button--quiet" type="submit">{{ $order->paid_at ? 'Not paid after all' : 'Mark as paid' }}</button></form>
                <details class="reject ask">
                    <summary class="button button--quiet">Change status</summary>
                    <form method="post" action="{{ route('store.orders.update', [$site, $order]) }}">
                        @csrf @method('put')
                        <x-pick name="status" label="Status" :value="$order->status" :options="array_map(fn ($row) => $row[0], Order::STATUSES)" hint="A cancelled order puts its products back into the stock." />
                        <button class="button" type="submit">Save</button>
                    </form>
                </details>
            </div>
        </section>

        <div class="pair pair--order">
            <section class="card chart-card" aria-labelledby="products">
                <h2 id="products">Products</h2>
                <ul class="order-items">
                    @foreach ($order->items as $item)
                        <li>
                            @if ($item->image)<img src="{{ SiteImage::small($item->image) }}" alt="" width="56" height="56">@else<span></span>@endif
                            <div><strong dir="auto">{{ $item->name }}</strong>@if ($item->option)<br><span dir="auto">{{ $item->option }}</span>@endif<br><span class="quiet">{{ $item->quantity }} × {{ $order->money($item->price) }}</span></div>
                            <span class="number">{{ $order->money($item->total()) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="sums">
                    <div><dt>Products</dt><dd>{{ $order->money($order->subtotal) }}</dd></div>
                    @if ($order->discount)<div><dt>Discount {{ $order->discount_code }}</dt><dd>−{{ $order->money($order->discount) }}</dd></div>@endif
                    <div><dt>Delivery</dt><dd>{{ $order->delivery ? $order->money($order->delivery) : 'Free' }}</dd></div>
                    <div class="sums__total"><dt>Total</dt><dd>{{ $order->money($order->total) }}</dd></div>
                </dl>
            </section>
            <section class="card chart-card" aria-labelledby="customer">
                <h2 id="customer">Customer</h2>
                <dl class="facts">
                    <div><dt>Name</dt><dd dir="auto">{{ $order->name }}@if ($before) <span class="quiet">({{ $before }} other {{ Str::plural('order', $before) }})</span>@endif</dd></div>
                    <div><dt>Phone</dt><dd><a href="tel:{{ preg_replace('/[^0-9+]/', '', $order->phone) }}">{{ $order->phone }}</a>@if ($order->chatNumber()) · <a href="https://wa.me/{{ $order->chatNumber() }}?text={{ rawurlencode("Hello {$order->name}, this is about your order #{$order->number}: {$page}") }}" target="_blank" rel="noopener">WhatsApp</a>@endif</dd></div>
                    @if ($order->email)<div><dt>Email</dt><dd><a href="mailto:{{ $order->email }}">{{ $order->email }}</a></dd></div>@endif
                    <div><dt>Address</dt><dd dir="auto">{{ $order->address }}<br>{{ $order->city }}</dd></div>
                    <div><dt>Payment</dt><dd>{{ Order::PAYMENTS[$order->payment] }}@if ($order->paid_at)<br><span class="quiet">Paid on {{ $time($order->paid_at) }}</span>@endif</dd></div>
                    @if ($order->note)<div><dt>Note</dt><dd dir="auto">{{ $order->note }}</dd></div>@endif
                </dl>
                <p class="quiet">The customer follows the order on <a href="{{ $page }}">this page</a>.</p>
            </section>
        </div>
    </div>
</x-layout>
