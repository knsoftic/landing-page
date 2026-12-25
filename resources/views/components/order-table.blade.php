@props(['site', 'orders'])
<div class="table-box" tabindex="0" role="region" aria-label="Orders">
    <table>
        <thead><tr><th scope="col">Order</th><th scope="col">Customer</th><th scope="col">Time</th><th scope="col">Status</th><th scope="col">Payment</th><th scope="col" class="number">Total</th></tr></thead>
        <tbody>
            @foreach ($orders as $order)
                <tr>
                    <th scope="row" class="when"><a class="row-link" href="{{ route('store.orders.show', [$site, $order]) }}">#{{ $order->number }}</a></th>
                    <td class="target" dir="auto">{{ $order->name }}, {{ $order->city }}</td>
                    <td class="when">{{ $order->created_at->timezone(config('sites.time_zone'))->format('j M, H:i') }}</td>
                    <td><x-order-badge :order="$order" /></td>
                    <td class="when">{{ App\Models\Order::PAYMENTS[$order->payment] }}, {{ $order->paid_at ? 'paid' : 'not paid' }}</td>
                    <td class="number when">{{ $order->money($order->total) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
