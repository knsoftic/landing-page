@use('App\Models\Activity')
<x-admin-layout title="Activity">
    <div class="page-head">
        <h1>Activity</h1>
        <form class="search search--wide" method="get" role="search">
            @if ($group)<input type="hidden" name="kind" value="{{ $group }}">@endif
            <label class="visually-hidden" for="q">Search by person, website or IP address</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Person, website or IP">
            <label class="visually-hidden" for="day">Day</label>
            <input id="day" name="day" type="date" value="{{ $day }}">
            <button class="button button--quiet" type="submit">Show</button>
        </form>
    </div>
    <nav class="tabs" aria-label="Kind">
        @foreach (['' => 'Everything'] + Activity::GROUPS as $key => $label)
            <a href="{{ route('admin.activity', array_filter(['kind' => $key, 'q' => $search, 'day' => $day])) }}" @if ((string) $group === $key) aria-current="page" @endif>@if ($key)<span class="kind kind--{{ $key }}"></span>@endif{{ $label }}</a>
        @endforeach
    </nav>
    <div class="card wide list-card"><x-activity-table :items="$activity" /></div>
    <x-pager :items="$activity" />
    <p class="quiet note">Times are in {{ Str::of(config('sites.time_zone'))->after('/')->replace('_', ' ') }} time. Logins, designs, edits, IP addresses and devices are written down from {{ Illuminate\Support\Carbon::parse('2026-12-25')->format('j F Y') }} on; older lines come from the dates we already had. We keep the log for one year.</p>
</x-admin-layout>
