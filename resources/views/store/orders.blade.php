@use('App\Models\Order')
<x-layout :title="'Orders for '.$site->address()" panel>
    <x-site-head :site="$site" title="Orders">
        <form class="search" method="get" role="search">
            @if ($current)<input type="hidden" name="status" value="{{ $current }}">@endif
            <label class="visually-hidden" for="q">Search by number, name or phone</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Number, name or phone">
            <button class="button button--quiet" type="submit">Search</button>
        </form>
    </x-site-head>
    <nav class="choice" aria-label="Status">
        @foreach (['' => ['All']] + Order::STATUSES as $key => [$label])
            <a href="{{ route('store.orders.index', array_filter([$site, 'status' => $key])) }}" @if ((string) $current === $key) aria-current="true" @endif>{{ $label }}&nbsp;<span>{{ $key === '' ? $counts->sum() : ($counts[$key] ?? 0) }}</span></a>
        @endforeach
    </nav>
    @if ($orders->isEmpty())
        <p class="empty">
            @if ($search !== '')
                Nothing here matches “{{ $search }}”.
            @elseif ($current)
                No orders with this status.
            @else
                No orders yet. Share <a href="{{ $site->url() }}/shop">{{ $site->address() }}/shop</a> with your customers, and the first order appears here.
            @endif
        </p>
    @else
        <section class="card chart-card"><x-order-table :site="$site" :orders="$orders" /></section>
        <x-pager :items="$orders" />
    @endif
</x-layout>
