@use('App\Http\Controllers\Admin\UserController')
<x-admin-layout title="Users">
    <div class="page-head">
        <h1>Users</h1>
        <form class="search" method="get">
            @if ($filter !== 'all')<input type="hidden" name="show" value="{{ $filter }}">@endif
            @if ($search !== '')<input type="hidden" name="q" value="{{ $search }}">@endif
            <label class="visually-hidden" for="sort">Order</label>
            <select id="sort" name="sort">@foreach (UserController::SORTS as $key => $label)<option value="{{ $key }}" @selected($key === $sort)>{{ $label }}</option>@endforeach</select>
            <button class="button button--quiet" type="submit">Show</button>
        </form>
    </div>
    <x-filters route="admin.users.index" :options="UserController::FILTERS" :current="$filter" :counts="$counts" :keep="['q' => $search, 'sort' => $sort === 'new' ? null : $sort]" />
    @if ($search !== '')
        <p class="notice notice--row notice--plain"><span>Found for <strong>{{ $search }}</strong>: {{ $users->total() }}</span><a href="{{ route('admin.users.index', array_filter(['show' => $filter === 'all' ? null : $filter])) }}">Show everybody</a></p>
    @endif
    @if ($users->isEmpty())
        <p class="empty">{{ $search !== '' ? "Nobody matches \"{$search}\"." : 'Nobody here at the moment.' }}</p>
    @else
        <div class="card wide list-card"><div class="table-box">
            <table class="rows table--middle">
                <thead><tr><th scope="col">Person</th><th scope="col">Status</th><th scope="col" class="number">Websites</th><th scope="col">Joined</th><th scope="col">Last seen</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        <tr>
                            <th scope="row"><span class="person"><x-avatar :name="$user->name" /><span class="people__text"><a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a><span class="quiet sub">{{ $user->email }}</span>@if ($user->phone)<span class="quiet sub">{{ $user->phone }}</span>@endif</span></span></th>
                            <td data-label="Status"><x-user-badge :user="$user" /></td>
                            <td data-label="Websites" class="number">{{ $user->sites_count }}</td>
                            <td data-label="Joined" class="when"><x-when :time="$user->created_at" /></td>
                            <td data-label="Last seen" class="when"><x-when :time="$user->last_seen_at" none="Not recorded yet" />@if ($user->last_ip)<span class="quiet sub">{{ $user->last_ip }}</span>@endif</td>
                            <td class="row-actions">
                                @if (! $user->hasVerifiedEmail() && ! $user->is_admin)
                                    <form method="post" action="{{ route('admin.users.confirm', $user) }}">@csrf<button class="button button--quiet button--small" type="submit" aria-label="Confirm by hand: the email of {{ $user->name }}">Confirm by hand</button></form>
                                @endif
                                <a class="button button--quiet button--small" href="{{ route('admin.users.show', $user) }}" aria-label="Open {{ $user->name }}">Open</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div></div>
        <x-pager :items="$users" />
    @endif
</x-admin-layout>
