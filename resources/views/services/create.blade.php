<x-layout title="New service" panel>
    <div class="page-head"><h1>New service</h1></div>

    @if ($pending)
        <section class="card" aria-labelledby="pending-title">
            <h2 id="pending-title">Your last order is {{ $pending->status === App\Enums\RequestStatus::Unpaid ? 'not paid yet' : 'waiting for review' }}</h2>
            <p>You ordered <strong class="address">{{ $pending->address() }}</strong> {{ $pending->created_at->diffForHumans() }}. You can order another service after this one is finished.</p>
            @if ($pending->status === App\Enums\RequestStatus::Unpaid)
                <a class="button" href="{{ route('orders.show', $pending) }}">Pay {{ $pending->priceText() }}</a>
            @else
                <a class="button" href="{{ route('services.index') }}">See my services</a>
            @endif
        </section>
    @else
        <p class="lead">A website on your own address, with the page builder included.</p>
        <form class="window" method="post" action="{{ route('services.store') }}">
            @csrf
            <x-address-bar label="Address for your website" :value="$name" />
            <div class="window__body">
                <x-field name="purpose" label="What is the website for?" type="textarea" rows="3" maxlength="500" hint="We read this when we review your order." />
                <button class="button" type="submit">{{ $list ? 'Order this name' : 'Send request' }}</button>
            </div>
        </form>
        <x-price-list :list="$list" class="card" />
    @endif
</x-layout>
