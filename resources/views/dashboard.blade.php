<x-layout title="Dashboard" panel>
    <div class="page-head">
        <h1>Welcome, {{ $user->name }}</h1>
        <a class="button" href="{{ route('services.create') }}">New service</a>
    </div>

    <dl class="stats">
        <div class="card"><dt>Active services</dt><dd>{{ $sites->count() }}</dd></div>
        <div class="card"><dt>Open orders</dt><dd>{{ $pending->count() }}</dd></div>
    </dl>

    <form class="window window--row" method="get" action="{{ route('domains') }}">
        <x-address-bar name="name" label="Check a name">
            <button class="button" type="submit">Check</button>
        </x-address-bar>
    </form>

    <div class="page-head page-head--section">
        <h2>My services</h2>
        @if ($sites->isNotEmpty() || $pending->isNotEmpty())
            <a href="{{ route('services.index') }}">See all</a>
        @endif
    </div>
    @if ($sites->isEmpty() && $pending->isEmpty())
        <p class="empty">You have no services yet. Check a name above to start your first website.</p>
    @else
        <ul class="request-list">
            @foreach ($pending as $item)
                <x-service :address="$item->address()" :state="$item->status->value" :label="$item->status->label()" :meta="'ordered '.$item->created_at->diffForHumans()">
                    @if ($item->status === App\Enums\RequestStatus::Unpaid)<div class="button-row"><a class="button" href="{{ route('orders.show', $item) }}">Pay {{ $item->priceText() }}</a></div>@endif
                </x-service>
            @endforeach
            @foreach ($sites->take(3) as $site)
                <x-service :address="$site->address()" state="approved" label="Active" :meta="'since '.$site->created_at->format('j F Y')" />
            @endforeach
        </ul>
    @endif
</x-layout>
