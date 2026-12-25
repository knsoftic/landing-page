<x-layout title="My addresses">
    <div class="page-head">
        <h1>My addresses</h1>
        @unless ($hasPending)
            <a class="button" href="{{ route('home') }}">Request an address</a>
        @endunless
    </div>

    @foreach ($sites as $site)
        <section class="card site-card">
            <h2 class="address">{{ $site->address() }}</h2>
            <p>This address belongs to you since {{ $site->created_at->format('j F Y') }}. The page builder is not open yet. You will find it here when it is ready.</p>
            <a class="button button--quiet" href="{{ $site->url() }}">Open {{ $site->address() }}</a>
        </section>
    @endforeach

    <h2>Requests</h2>
    @if ($requests->isEmpty())
        <p class="empty">You have not requested an address yet.</p>
    @else
        <ul class="request-list">
            @foreach ($requests as $item)
                <li class="card request">
                    <div class="request__head">
                        <h3 class="address">{{ $item->address() }}</h3>
                        <x-status-badge :status="$item->status" />
                    </div>
                    <p class="request__meta">Sent {{ $item->created_at->diffForHumans() }}@if ($item->reviewed_at), answered {{ $item->reviewed_at->diffForHumans() }}@endif</p>
                    @if ($item->rejection_reason)
                        <p><strong>Reason:</strong> {{ $item->rejection_reason }}</p>
                    @endif
                </li>
            @endforeach
        </ul>
    @endif
</x-layout>
