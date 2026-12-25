@use('App\Enums\RequestStatus')
<x-layout title="My services" panel>
    <div class="page-head">
        <h1>My services</h1>
        <a class="button" href="{{ route('services.create') }}">New service</a>
    </div>

    @if ($sites->isEmpty() && $requests->isEmpty())
        <p class="empty">You have no services yet. <a href="{{ route('domains') }}">Check a name</a> to start your first website.</p>
    @else
        <ul class="request-list">
            @foreach ($sites as $site)
                <x-service :address="$site->address()" :state="$site->disabled_at ? 'rejected' : 'approved'" :label="$site->disabled_at ? 'Switched off' : 'Active'" :meta="'since '.$site->created_at->format('j F Y')">
                    @if ($site->disabled_at)
                        <p>We have taken this website offline, so visitors cannot open it. Please write to us.</p>
                    @elseif (! $site->published_at)
                        <p>Your website is not online yet. Open the page builder, make it yours and publish it.</p>
                    @elseif ($site->hasUnpublishedChanges())
                        <p>Online since {{ $site->published_at->diffForHumans() }}. You have changes that are not published yet.</p>
                    @else
                        <p>Online, last published {{ $site->published_at->diffForHumans() }}.</p>
                    @endif
                    @if ($site->new_orders)
                        <p><a href="{{ route('store.orders.index', [$site, 'status' => 'new']) }}"><strong>{{ $site->new_orders }} new {{ Str::plural('order', $site->new_orders) }}</strong></a> in your store.</p>
                    @endif
                    <div class="button-row">
                        <a class="button" href="{{ route('builder.show', $site) }}">Open page builder</a>
                        <a class="button button--quiet" href="{{ route('analytics', $site) }}">Analytics</a>
                        <a class="button button--quiet" href="{{ route('store.show', $site) }}">Store</a>
                        <a class="button button--quiet" href="{{ $site->url() }}">Open website</a>
                    </div>
                </x-service>
            @endforeach
            @foreach ($requests as $item)
                <x-service :address="$item->address()" :state="$item->status->value" :label="$item->status->label()"
                    :meta="'ordered '.$item->created_at->diffForHumans().($item->reviewed_at ? ', answered '.$item->reviewed_at->diffForHumans() : '')">
                    @if ($item->status === RequestStatus::Unpaid)
                        @if ($item->payment?->status === 'refused')<p><strong>We could not find your payment.</strong> {{ $item->payment->note }}</p>@endif
                        <p>We keep this name for you until {{ $item->pay_until->timezone(config('sites.time_zone'))->format('j F, H:i') }}.</p>
                        <div class="button-row"><a class="button" href="{{ route('orders.show', $item) }}">Pay {{ $item->priceText() }}</a></div>
                    @elseif ($item->status === RequestStatus::Pending)
                        <p>{{ $item->price ? 'We are checking your payment of '.$item->priceText().' and email you the answer.' : 'We check every order by hand and email you the answer.' }}</p>
                    @elseif ($item->rejection_reason)
                        <p><strong>Reason:</strong> {{ $item->rejection_reason }}</p>
                    @endif
                </x-service>
            @endforeach
        </ul>
    @endif
</x-layout>
