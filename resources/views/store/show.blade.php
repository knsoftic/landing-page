@php
    use App\Store\Sales;
    use App\Support\Money;
    use App\Support\Report;

    $currency = $settings['currency'];
    $total = $daily->sum('total');
    $orders = $daily->sum('orders');
    $top = Report::ceiling((int) ceil($daily->max('total') / 100));
    $marks = [0, intdiv(Sales::DAYS, 2), Sales::DAYS - 1];
@endphp
<x-layout :title="'Store for '.$site->address()" panel>
    <x-site-head :site="$site" title="Store"><a class="button" href="{{ route('store.products.create', $site) }}">Add a product</a></x-site-head>

    <div class="stack stack--page">
        @if (! $settings['open'])
            <p class="notice notice--wait">Your store is closed. Visitors do not see your products. <a href="{{ route('store.settings', $site) }}">Open it in the settings</a></p>
        @elseif (! $site->published_at)
            <p class="notice notice--wait">Your website is not online yet, so nobody can order. <a href="{{ route('builder.show', $site) }}">Publish it in the page builder</a></p>
        @endif
        @if (! $products)
            <p class="empty">Your store is empty. <a href="{{ route('store.products.create', $site) }}">Add your first product</a>, with a picture and a price.</p>
        @elseif ($samples)
            <p class="notice notice--wait">{{ $samples }} {{ Str::plural('product', $samples) }} in your store {{ $samples === 1 ? 'is a sample' : 'are samples' }}. <a href="{{ route('store.products.index', $site) }}">Change or delete them</a> before you sell.</p>
        @endif

        <dl class="stats stats--3">
            <div class="card"><dt>Sales in {{ Sales::DAYS }} days</dt><dd>{{ Money::format($total, $currency) }}</dd></div>
            <div class="card"><dt>Orders in {{ Sales::DAYS }} days</dt><dd>{{ number_format($orders) }}</dd>@if ($orders)<dd class="stats__change">{{ Money::format(intdiv($total, $orders), $currency) }} on average</dd>@endif</div>
            <div class="card"><dt>New orders to confirm</dt><dd>{{ number_format($waiting) }}</dd>@if ($waiting)<dd class="stats__change"><a href="{{ route('store.orders.index', [$site, 'status' => 'new']) }}">Look at them</a></dd>@endif</div>
        </dl>

        @if ($orders)
            <section class="card chart-card" aria-labelledby="sales">
                <h2 id="sales">Sales per day</h2>
                <div class="chart" tabindex="0" role="group" aria-label="Sales per day. Use the arrow keys to read each day.">
                    <div class="chart__scale" aria-hidden="true">@foreach ([$top, $top / 2, 0] as $mark)<span>{{ $mark ? Money::format((int) ($mark * 100), $currency) : 0 }}</span>@endforeach</div>
                    <div class="chart__plot">
                        @foreach ($daily as $row)
                            <span class="chart__day" data-main="{{ Money::format($row['total'], $currency) }}" data-rest="{{ $row['orders'] }} {{ Str::plural('order', $row['orders']) }}" data-name="{{ $row['day']->format('l, j F') }}"><i style="height:{{ round($row['total'] / $top, 2) }}%"></i></span>
                        @endforeach
                        <div class="chart__tip" role="status" hidden></div>
                    </div>
                    <div class="chart__names" aria-hidden="true">@foreach ($marks as $mark)<span>{{ $daily[$mark]['day']->format('j M') }}</span>@endforeach</div>
                </div>
                <details class="more">
                    <summary>Show as a table</summary>
                    <div class="table-box" tabindex="0" role="region" aria-label="Sales per day">
                        <table>
                            <thead><tr><th scope="col">Day</th><th scope="col" class="number">Orders</th><th scope="col" class="number">Sales</th></tr></thead>
                            <tbody>
                                @foreach ($daily->reverse() as $row)
                                    <tr><th scope="row">{{ $row['day']->format('D, j M') }}</th><td class="number">{{ $row['orders'] }}</td><td class="number">{{ Money::format($row['total'], $currency) }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </section>
        @endif

        <section class="card chart-card" aria-labelledby="newest">
            <div class="request__head"><h2 id="newest">Newest orders</h2>@if ($newest->isNotEmpty())<a href="{{ route('store.orders.index', $site) }}">All orders</a>@endif</div>
            @if ($newest->isEmpty())
                <p class="quiet">No orders yet. Share <a href="{{ $site->url() }}/shop">{{ $site->address() }}/shop</a> with your customers.</p>
            @else
                <x-order-table :site="$site" :orders="$newest" />
            @endif
        </section>

        <div class="pair">
            @if ($best->isNotEmpty())
                <section class="card chart-card" aria-labelledby="best">
                    <div class="request__head"><h2 id="best">Sold most</h2><span class="quiet">Pieces in {{ Sales::DAYS }} days</span></div>
                    <ul class="bars">
                        @foreach ($best as $row)
                            <li><span class="bars__name" dir="auto">{{ $row->name }}</span><span class="bars__value">{{ number_format($row->times) }}</span><i style="width:{{ round($row->times / $best->max('times') * 100, 1) }}%"></i></li>
                        @endforeach
                    </ul>
                </section>
            @endif
            @if ($low->isNotEmpty())
                <section class="card chart-card" aria-labelledby="low">
                    <div class="request__head"><h2 id="low">Almost sold out</h2><span class="quiet">Pieces left</span></div>
                    <ul class="plain-list">
                        @foreach ($low as $product)
                            <li><a href="{{ route('store.products.edit', [$site, $product]) }}" dir="auto">{{ $product->name }}</a><strong>{{ $product->stock ?: 'Sold out' }}</strong></li>
                        @endforeach
                    </ul>
                </section>
            @endif
        </div>
    </div>
    @push('scripts')<script src="{{ asset('js/chart.js') }}?v={{ filemtime(public_path('js/chart.js')) }}" defer></script>@endpush
</x-layout>
