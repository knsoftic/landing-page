@use('App\Http\Controllers\Admin\WebsiteController')
<x-admin-layout title="Websites">
    <div class="page-head">
        <h1>Websites</h1>
        <form class="search" method="get" role="search">
            @if ($filter !== 'all')<input type="hidden" name="show" value="{{ $filter }}">@endif
            @if ($template)<input type="hidden" name="template" value="{{ $template }}">@endif
            <label class="visually-hidden" for="q">Search by address or owner</label>
            <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Address or owner">
            <button class="button button--quiet" type="submit">Search</button>
        </form>
    </div>
    <x-filters route="admin.websites.index" :options="WebsiteController::FILTERS" :current="$filter" :counts="$counts" :keep="['q' => $search, 'template' => $template]" />
    @if ($template)
        <p class="notice notice--row notice--plain"><span>Only websites with the design <strong>{{ App\Builder\Templates::all()[$template]['label'] }}</strong></span><a href="{{ route('admin.websites.index', array_filter(['show' => $filter === 'all' ? null : $filter, 'q' => $search])) }}">Show all designs</a></p>
    @endif
    @if ($sites->isEmpty())
        <p class="empty">{{ $search !== '' ? "No website matches \"{$search}\"." : 'No websites here at the moment.' }}</p>
    @else
        <div class="card wide list-card"><div class="table-box">
            <table class="rows table--middle">
                <thead><tr><th scope="col">Address</th><th scope="col">Owner</th><th scope="col">Status</th><th scope="col">Design</th><th scope="col">Last published</th><th scope="col" class="number">Views, 30 days</th><th scope="col" class="number">Orders</th></tr></thead>
                <tbody>
                    @foreach ($sites as $site)
                        <tr>
                            <th scope="row"><a class="address" href="{{ route('admin.websites.show', $site) }}">{{ $site->address() }}</a></th>
                            <td data-label="Owner"><a href="{{ route('admin.users.show', $site->user) }}">{{ $site->user->name }}</a><span class="quiet sub">{{ $site->user->email }}</span></td>
                            <td data-label="Status"><x-site-badge :site="$site" /></td>
                            <td data-label="Design"><x-design-name :site="$site" /></td>
                            <td data-label="Last published" class="when"><x-when :time="$site->published_at" /></td>
                            <td data-label="Views, 30 days" class="number">{{ number_format($site->views_count) }}</td>
                            <td data-label="Orders" class="number">{{ number_format($site->orders_count) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
        <x-pager :items="$sites" />
    @endif
</x-admin-layout>
