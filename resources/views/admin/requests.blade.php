@use('App\Enums\RequestStatus')
<x-admin-layout title="Requests">
    <div class="page-head">
        <h1>Address requests</h1>
        <form class="search" method="get" role="search">
            <input type="hidden" name="status" value="{{ $current->value }}">
            <label class="visually-hidden" for="q">Search by address, name or email</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Address, name or TID">
            <button class="button button--quiet" type="submit">Search</button>
        </form>
    </div>

    <nav class="tabs" aria-label="Request status">
        @foreach (RequestStatus::cases() as $case)
            <a href="{{ route('admin.requests.index', ['status' => $case->value]) }}" @if ($case === $current) aria-current="page" @endif>
                {{ ['pending' => 'To review', 'unpaid' => 'Not paid yet'][$case->value] ?? $case->label() }} <span class="tabs__count">{{ $counts[$case->value] ?? 0 }}</span>
            </a>
        @endforeach
    </nav>

    @if ($income)
        <p class="income">Received so far: <strong>{{ implode(' + ', $income) }}</strong></p>
    @endif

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

                    @if ($item->price)
                        <p><strong>{{ $item->priceText() }}</strong>@if ($item->status === RequestStatus::Unpaid) <span class="quiet">not paid yet, reserved until {{ $item->pay_until->timezone(config('sites.time_zone'))->format('j M, H:i') }}</span>@endif</p>
                    @endif
                    @foreach ($item->payments as $payment)
                        <div class="paid paid--{{ $payment->status }}">
                            <dl>
                                <div><dt>Paid by</dt><dd dir="auto">{{ $payment->method }}</dd></div>
                                <div><dt>Amount</dt><dd>{{ $payment->money() }}</dd></div>
                                <div><dt>Transaction number</dt><dd>{{ $payment->reference }}</dd></div>
                                <div><dt>Sent from</dt><dd dir="auto">{{ $payment->sender }}</dd></div>
                                <div><dt>Time</dt><dd>{{ $payment->created_at->timezone(config('sites.time_zone'))->format('j M, H:i') }}</dd></div>
                                <div><dt>Payment</dt><dd>{{ ['waiting' => 'Not checked yet', 'accepted' => 'Received', 'refused' => 'Not found'][$payment->status] }}</dd></div>
                            </dl>
                            @if ($payment->receipt)
                                <a href="{{ route('admin.payments.receipt', $payment) }}" target="_blank" rel="noopener"><img src="{{ route('admin.payments.receipt', $payment) }}" alt="Receipt for {{ $payment->reference }}, opens large" loading="lazy" width="96" height="128"></a>
                            @endif
                        </div>
                    @endforeach

                    @if (in_array($item->status, [RequestStatus::Pending, RequestStatus::Unpaid], true))
                        <div class="request__actions">
                            <form method="post" action="{{ route('admin.requests.approve', $item) }}">
                                @csrf
                                <button @class(['button', 'button--quiet' => $item->status === RequestStatus::Unpaid]) type="submit">{{ ! $item->price ? 'Approve' : ($item->status === RequestStatus::Unpaid ? 'Approve without payment' : 'Payment received, approve') }}<span class="visually-hidden"> {{ $item->address() }}</span></button>
                            </form>
                            @if ($item->price && $item->status === RequestStatus::Pending)
                                <details class="reject">
                                    <summary class="button button--quiet" aria-label="Payment for {{ $item->address() }} not found">Payment not found</summary>
                                    <form method="post" action="{{ route('admin.requests.ask', $item) }}">
                                        @csrf
                                        <label for="note-{{ $item->id }}">What should they check? <span class="field__optional">(optional, the person sees it)</span></label>
                                        <textarea id="note-{{ $item->id }}" name="note" rows="2" maxlength="500"></textarea>
                                        <button class="button" type="submit">Ask for the payment again</button>
                                    </form>
                                </details>
                            @endif
                            <details class="reject">
                                <summary class="button button--quiet" aria-label="Reject {{ $item->address() }}">Reject</summary>
                                <form method="post" action="{{ route('admin.requests.reject', $item) }}">
                                    @csrf
                                    <label for="reason-{{ $item->id }}">Reason <span class="field__optional">(optional, the person sees it)</span></label>
                                    <textarea id="reason-{{ $item->id }}" name="reason" rows="2" maxlength="500"></textarea>
                                    @if ($item->payments->isNotEmpty())<p class="quiet">If the money has arrived, please send it back yourself.</p>@endif
                                    <button class="button button--danger" type="submit">Reject request</button>
                                </form>
                            </details>
                        </div>
                    @else
                        <p class="request__meta">
                            @if ($item->status === RequestStatus::Cancelled)
                                {{ $item->rejection_reason ? 'Cancelled, because nobody paid in time' : 'Cancelled '.$item->updated_at->diffForHumans().' by the customer' }}
                            @else
                                {{ $item->status->label() }} {{ $item->reviewed_at?->diffForHumans() }} by {{ $item->reviewer?->name ?? 'a removed admin' }}
                            @endif
                        </p>
                        @if ($item->rejection_reason && $item->status !== RequestStatus::Cancelled)
                            <p><strong>Reason:</strong> {{ $item->rejection_reason }}</p>
                        @endif
                    @endif
                </li>
            @endforeach
        </ul>

        <x-pager :items="$requests" />
    @endif
</x-admin-layout>
