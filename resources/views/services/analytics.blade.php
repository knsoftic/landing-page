@php
    use App\Support\Report;
    use App\Support\Visitor;
    use Illuminate\Support\Carbon;

    $zone = config('sites.time_zone');
    $totals = $report->totals();
    $local = fn (string $time) => Carbon::parse($time, 'UTC')->timezone($zone);
@endphp
<x-layout :title="'Analytics for '.$site->address()" panel>
    <x-site-head :site="$site" title="Analytics" />

    <nav class="choice" aria-label="Time">
        @foreach (Report::RANGES as $days => $label)
            <a href="{{ route('analytics', [$site, 'days' => $days]) }}" @if ($report->days === $days) aria-current="true" @endif>{{ $label }}</a>
        @endforeach
    </nav>

    @if (! $site->published_at)
        <p class="empty">Your website is not online yet. As soon as you publish it, you see here who visits it and what they press.</p>
    @elseif ($totals['views']['value'] + $totals['clicks']['value'] === 0)
        <p class="empty">Nobody has opened your website in the last {{ $report->days }} days. Share <a href="{{ $site->url() }}">{{ $site->address() }}</a>, and the first visit appears here right away.</p>
    @else
        <dl class="stats stats--3">
            @foreach ($totals as $total)
                <div class="card">
                    <dt>{{ $total['label'] }}</dt>
                    <dd>{{ number_format($total['value']) }}</dd>
                    @if ($total['change'] !== null)
                        <dd class="stats__change">{{ $total['change'] > 0 ? '+' : ($total['change'] < 0 ? '−' : '') }}{{ abs($total['change']) }}% against the {{ $report->days }} days before</dd>
                    @endif
                </div>
            @endforeach
        </dl>

        <x-day-chart id="daily" title="Visitors per day" label="Visitors" :rows="$daily->map(fn ($row) => ['day' => $row['day'], 'value' => $row['visitors'], 'main' => $row['visitors'].' '.Str::plural('visitor', $row['visitors']), 'rest' => $row['views'].' '.Str::plural('page view', $row['views']).', '.$row['clicks'].' '.Str::plural('click', $row['clicks'])])">
            <details class="more">
                <summary>Show as a table</summary>
                <div class="table-box" tabindex="0" role="region" aria-label="Numbers per day">
                    <table>
                        <thead><tr><th scope="col">Day</th><th scope="col" class="number">Visitors</th><th scope="col" class="number">Page views</th><th scope="col" class="number">Clicks</th></tr></thead>
                        <tbody>
                            @foreach ($daily->reverse() as $row)
                                <tr><th scope="row">{{ $row['day']->format('D, j M') }}</th><td class="number">{{ $row['visitors'] }}</td><td class="number">{{ $row['views'] }}</td><td class="number">{{ $row['clicks'] }}</td></tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </details>
        </x-day-chart>

        <section class="card chart-card" aria-labelledby="buttons">
            <h2 id="buttons">Buttons and links</h2>
            @if (($buttons = $report->buttons())->isEmpty())
                <p class="quiet">Nobody has pressed a button yet.</p>
            @else
                <div class="table-box" tabindex="0" role="region" aria-labelledby="buttons">
                    <table>
                        <thead><tr><th scope="col">Button</th><th scope="col">Leads to</th><th scope="col" class="number">Clicks</th><th scope="col" class="number">People</th><th scope="col">Last click</th></tr></thead>
                        <tbody>
                            @foreach ($buttons as $row)
                                <tr>
                                    <th scope="row" dir="auto">{{ $row->label ?? 'Picture' }}</th>
                                    <td class="target">{{ $row->target ?? 'Stays on the page' }}</td>
                                    <td class="number">{{ number_format($row->times) }}</td>
                                    <td class="number">{{ number_format($row->people) }}</td>
                                    <td class="when">{{ $local($row->last)->format('j M, H:i') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>

        <div class="pair">
            @foreach ([
                'Countries' => ['country', fn ($name) => Visitor::countryName($name)],
                'Where they come from' => ['source', fn ($name) => $name === 'direct' ? 'Typed in or opened from an app' : $name],
                'Pages' => ['page', fn ($name) => $name === '/' ? 'First page' : $name],
                'Devices' => ['device', fn ($name) => $name],
                'Browsers' => ['browser', fn ($name) => $name],
                'Systems' => ['system', fn ($name) => $name],
            ] as $title => [$column, $name])
                @php $rows = $report->top($column); $most = max(1, $rows->max('people')); @endphp
                <section class="card chart-card" aria-label="{{ $title }}">
                    <div class="request__head"><h2>{{ $title }}</h2><span class="quiet">Visitors</span></div>
                    @if ($rows->isEmpty())
                        <p class="quiet">Nothing here yet.</p>
                    @else
                        <ul class="bars">
                            @foreach ($rows as $row)
                                <li title="{{ $name($row->name) }}: {{ $row->people }} {{ Str::plural('visitor', $row->people) }}, {{ $row->times }} {{ Str::plural('page view', $row->times) }}">
                                    <span class="bars__name">{{ $name($row->name) }}</span><span class="bars__value">{{ number_format($row->people) }}</span>
                                    <i style="width:{{ round($row->people / $most * 100, 1) }}%"></i>
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </section>
            @endforeach
        </div>

        <section class="card chart-card" id="activity" aria-labelledby="activity-title">
            <div class="request__head">
                <h2 id="activity-title">What happened</h2>
                <nav class="choice choice--small" aria-label="Show">
                    @foreach (['all' => 'Everything', 'clicks' => 'Only clicks'] as $key => $label)
                        <a href="{{ route('analytics', [$site, 'days' => $report->days, 'only' => $key]) }}#activity" @if ($only === $key) aria-current="true" @endif>{{ $label }}</a>
                    @endforeach
                </nav>
            </div>
            @if ($activity->isEmpty())
                <p class="quiet">Nothing here yet.</p>
            @else
                <div class="table-box" tabindex="0" role="region" aria-labelledby="activity-title">
                    <table>
                        <thead><tr><th scope="col">Time</th><th scope="col">What</th><th scope="col">Page</th><th scope="col">Country</th><th scope="col">IP address</th><th scope="col">Device</th></tr></thead>
                        <tbody>
                            @foreach ($activity as $event)
                                <tr>
                                    <td class="when"><time datetime="{{ $event->created_at->toIso8601String() }}">{{ $event->created_at->timezone($zone)->format('j M, H:i:s') }}</time></td>
                                    <th scope="row" class="target" dir="auto">{{ $event->what() }}</th>
                                    <td class="target">{{ $event->page }}</td>
                                    <td class="when">{{ $event->countryName() }}</td>
                                    <td class="when">{{ $event->ip }}</td>
                                    <td class="when">{{ $event->device }}, {{ $event->browser }}, {{ $event->system }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <x-pager :items="$activity" />
            @endif
        </section>
        <p class="quiet">Times are in {{ Str::of($zone)->after('/')->replace('_', ' ') }} time. The country comes from the clock of the device, so it can be wrong when somebody travels. We keep visits for {{ App\Models\SiteEvent::KEEP_DAYS }} days.</p>
    @endif
    @push('scripts')<script src="{{ asset('js/chart.js') }}?v={{ filemtime(public_path('js/chart.js')) }}" defer></script>@endpush
</x-layout>
