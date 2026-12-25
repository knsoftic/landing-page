@props(['id', 'title', 'rows', 'label'])
@php
    // $rows: list of [day, value, main text, rest text]
    $rows = collect($rows)->values();
    $top = App\Support\Report::ceiling($rows->max('value'));
    $last = $rows->count() - 1;
    $marks = $last < 7 ? range(0, $last) : [0, intdiv($last + 1, 2), $last];
@endphp
<section class="card chart-card" aria-labelledby="{{ $id }}">
    <h2 id="{{ $id }}">{{ $title }}</h2>
    <div class="chart" tabindex="0" role="group" aria-label="{{ $title }}. Use the arrow keys to read each day.">
        <div class="chart__scale" aria-hidden="true"><span>{{ number_format($top) }}</span><span>{{ number_format($top / 2) }}</span><span>0</span></div>
        <div class="chart__plot">
            @foreach ($rows as $row)
                <span class="chart__day" data-name="{{ $row['day']->format('l, j F') }}" data-main="{{ $row['main'] }}" data-rest="{{ $row['rest'] ?? '' }}"><i style="height:{{ round($row['value'] / $top * 100, 2) }}%"></i></span>
            @endforeach
            <div class="chart__tip" role="status" hidden></div>
        </div>
        <div @class(['chart__names', 'chart__names--all' => count($marks) > 3]) aria-hidden="true">@foreach ($marks as $mark)<span>{{ $rows[$mark]['day']->format('j M') }}</span>@endforeach</div>
    </div>
    @if ($slot->isNotEmpty())
        {{ $slot }}
    @else
        <details class="more">
            <summary>Show as a table</summary>
            <div class="table-box" tabindex="0" role="region" aria-label="{{ $title }}, as a table">
                <table>
                    <thead><tr><th scope="col">Day</th><th scope="col" class="number">{{ $label }}</th></tr></thead>
                    <tbody>@foreach ($rows->reverse() as $row)<tr><th scope="row">{{ $row['day']->format('D, j M') }}</th><td class="number">{{ number_format($row['value']) }}</td></tr>@endforeach</tbody>
                </table>
            </div>
        </details>
    @endif
</section>
