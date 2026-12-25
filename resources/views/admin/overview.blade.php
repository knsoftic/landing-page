<x-admin-layout title="Overview">
    <div class="page-head"><h1>Overview</h1><p class="quiet">{{ now(config('sites.time_zone'))->format('l, j F Y') }}</p></div>

    <dl class="tiles">
        @foreach ($numbers as [$label, $value, $note, $link])
            <div class="card tile">
                <dt>@if ($link)<a href="{{ $link }}">{{ $label }}</a>@else{{ $label }}@endif</dt>
                <dd>{{ is_int($value) ? number_format($value) : $value }}</dd>
                <dd class="quiet">{{ $note }}</dd>
            </div>
        @endforeach
    </dl>

    @if ($waiting)
        <section class="card todo" aria-labelledby="todo">
            <h2 id="todo">To look at</h2>
            <ul>
                @foreach ($waiting as [$icon, $count, $one, $many, $link])
                    <li><a href="{{ $link }}"><x-icon :name="$icon" /><span><strong>{{ $count }}</strong> {{ $count === 1 ? $one : $many }}</span></a></li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="pair">
        <x-day-chart id="visits" title="Visitors on all websites" label="Visitors" :rows="$visits->map(fn ($row) => ['day' => $row['day'], 'value' => $row['total'], 'main' => $row['total'].' '.Str::plural('visitor', $row['total'])])" />
        <x-day-chart id="joined" title="New accounts" label="Accounts" :rows="$joined->map(fn ($row) => ['day' => $row['day'], 'value' => $row['total'], 'main' => $row['total'].' new '.Str::plural('account', $row['total'])])" />
    </div>

    <section class="card wide" aria-labelledby="latest">
        <div class="request__head"><h2 id="latest">What happened last</h2><a href="{{ route('admin.activity') }}">See everything</a></div>
        <x-activity-table :items="$activity" />
    </section>

    <div class="pair">
        <section class="card wide" aria-labelledby="newest">
            <div class="request__head"><h2 id="newest">Newest users</h2><a href="{{ route('admin.users.index') }}">All users</a></div>
            <ul class="people">
                @foreach ($users as $user)
                    <li><x-avatar :name="$user->name" /><span class="people__text"><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a><span class="quiet sub">{{ $user->email }}</span></span><span class="quiet"><x-when :time="$user->created_at" short /></span></li>
                @endforeach
            </ul>
        </section>
        <section class="card wide" aria-labelledby="designs">
            <div class="request__head"><h2 id="designs">Most used designs</h2><a href="{{ route('admin.templates') }}">All templates</a></div>
            @if ($templates->isEmpty())
                <p class="quiet">Nobody has chosen a design yet.</p>
            @else
                <ul class="bars">
                    @foreach ($templates as $row)
                        <li><a class="bars__name" href="{{ route('admin.websites.index', ['template' => $row['key']]) }}">{{ $row['label'] }}</a><span class="bars__value">{{ $row['sites'] }}</span><i style="width:{{ round($row['sites'] / $templates->max('sites') * 100, 1) }}%"></i></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>
    @push('scripts')<script src="{{ asset('js/chart.js') }}?v={{ filemtime(public_path('js/chart.js')) }}" defer></script>@endpush
</x-admin-layout>
