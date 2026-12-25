@use('App\Support\Money')
<x-layout :title="'Customers of '.$site->address()" panel>
    <x-site-head :site="$site" title="Customers">
        <form class="search" method="get" role="search">
            <label class="visually-hidden" for="q">Search by name, phone or city</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Name, phone or city">
            <button class="button button--quiet" type="submit">Search</button>
        </form>
    </x-site-head>
    <div class="stack stack--page">
        @if ($customers->isEmpty())
            <p class="empty">{{ $search !== '' ? "Nobody matches “{$search}”." : 'Nobody has ordered yet. Everybody who orders appears here.' }}</p>
        @else
            <section class="card chart-card">
                <div class="table-box" tabindex="0" role="region" aria-label="Customers">
                    <table>
                        <thead><tr><th scope="col">Name</th><th scope="col">Phone</th><th scope="col">City</th><th scope="col">Last order</th><th scope="col" class="number">Orders</th><th scope="col" class="number">Bought for</th></tr></thead>
                        <tbody>
                            @foreach ($customers as $customer)
                                <tr>
                                    <th scope="row" class="target" dir="auto"><a class="row-link" href="{{ route('store.orders.index', [$site, 'q' => $customer->phone]) }}">{{ $customer->name }}</a></th>
                                    <td class="when">{{ $customer->phone }}</td>
                                    <td class="target" dir="auto">{{ $customer->city }}</td>
                                    <td class="when">{{ Illuminate\Support\Carbon::parse($customer->last, 'UTC')->timezone(config('sites.time_zone'))->format('j M Y') }}</td>
                                    <td class="number">{{ $customer->orders }}</td>
                                    <td class="number when">{{ Money::format((int) $customer->total, $currency) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
            <x-pager :items="$customers" />
        @endif
    </div>
</x-layout>
