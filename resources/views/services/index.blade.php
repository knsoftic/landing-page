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
                <x-service :address="$site->address()" state="approved" label="Active" :meta="'since '.$site->created_at->format('j F Y')">
                    <p>The page builder is not open yet. You will find it here when it is ready.</p>
                    <a class="button button--quiet" href="{{ $site->url() }}">Open website</a>
                </x-service>
            @endforeach
            @foreach ($requests as $item)
                <x-service :address="$item->address()" :state="$item->status->value" :label="$item->status->label()"
                    :meta="'ordered '.$item->created_at->diffForHumans().($item->reviewed_at ? ', answered '.$item->reviewed_at->diffForHumans() : '')">
                    @if ($item->status === RequestStatus::Pending)
                        <p>We check every order by hand and email you the answer.</p>
                    @elseif ($item->rejection_reason)
                        <p><strong>Reason:</strong> {{ $item->rejection_reason }}</p>
                    @endif
                </x-service>
            @endforeach
        </ul>
    @endif
</x-layout>
