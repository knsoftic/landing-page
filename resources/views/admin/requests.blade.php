@use('App\Enums\RequestStatus')
<x-layout title="Requests" panel>
    <div class="page-head">
        <h1>Address requests</h1>
        <form class="search" method="get" role="search">
            <input type="hidden" name="status" value="{{ $current->value }}">
            <label class="visually-hidden" for="q">Search by address, name or email</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Address, name or email">
            <button class="button button--quiet" type="submit">Search</button>
        </form>
    </div>

    <nav class="tabs" aria-label="Request status">
        @foreach (RequestStatus::cases() as $case)
            <a href="{{ route('admin.requests.index', ['status' => $case->value]) }}" @if ($case === $current) aria-current="page" @endif>
                {{ $case === RequestStatus::Pending ? 'Waiting' : $case->label() }} <span class="tabs__count">{{ $counts[$case->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    @if ($requests->isEmpty())
        <p class="empty">
            @if ($search !== '')
                Nothing here matches "{{ $search }}".
            @elseif ($current === RequestStatus::Pending)
                No requests are waiting. New ones appear here.
            @else
                Nothing {{ strtolower($current->label()) }} yet.
            @endif
        </p>
    @else
        <ul class="request-list">
            @foreach ($requests as $item)
                <li class="card request">
                    <div class="request__head">
                        <h2 class="address">{{ $item->address() }}</h2>
                        <p class="request__meta">Sent <time datetime="{{ $item->created_at->toIso8601String() }}" title="{{ $item->created_at->format('j M Y H:i') }} UTC">{{ $item->created_at->diffForHumans() }}</time></p>
                    </div>
                    <p class="request__purpose">{{ $item->purpose }}</p>
                    <p class="request__person">
                        <strong>{{ $item->user->name }}</strong>
                        <a href="mailto:{{ $item->user->email }}">{{ $item->user->email }}</a>
                        @if ($item->user->phone)
                            <a href="tel:{{ preg_replace('/[^0-9+]/', '', $item->user->phone) }}">{{ $item->user->phone }}</a>
                        @endif
                    </p>

                    @if ($item->status === RequestStatus::Pending)
                        <div class="request__actions">
                            <form method="post" action="{{ route('admin.requests.approve', $item) }}">
                                @csrf
                                <button class="button" type="submit" aria-label="Approve {{ $item->address() }}">Approve</button>
                            </form>
                            <details class="reject">
                                <summary class="button button--quiet" aria-label="Reject {{ $item->address() }}">Reject</summary>
                                <form method="post" action="{{ route('admin.requests.reject', $item) }}">
                                    @csrf
                                    <label for="reason-{{ $item->id }}">Reason <span class="field__optional">(optional, the person sees it)</span></label>
                                    <textarea id="reason-{{ $item->id }}" name="reason" rows="2" maxlength="500"></textarea>
                                    <button class="button button--danger" type="submit">Reject request</button>
                                </form>
                            </details>
                        </div>
                    @else
                        <p class="request__meta">
                            {{ $item->status->label() }} {{ $item->reviewed_at?->diffForHumans() }} by {{ $item->reviewer?->name ?? 'a removed admin' }}
                        </p>
                        @if ($item->rejection_reason)
                            <p><strong>Reason:</strong> {{ $item->rejection_reason }}</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>

        @if ($requests->hasPages())
            <nav class="pager" aria-label="Pages">
                @if ($requests->previousPageUrl())<a class="button button--quiet" href="{{ $requests->previousPageUrl() }}">Previous</a>@endif
                <span>Page {{ $requests->currentPage() }} of {{ $requests->lastPage() }}</span>
                @if ($requests->nextPageUrl())<a class="button button--quiet" href="{{ $requests->nextPageUrl() }}">Next</a>@endif
            </nav>
        @endif
    @endif
</x-layout>
