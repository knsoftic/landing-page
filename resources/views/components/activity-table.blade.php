@props(['items', 'person' => true, 'site' => true])
@if ($items->isEmpty())
    <p class="empty">Nothing here yet.</p>
@else
    <div class="table-box">
        <table class="rows">
            <thead><tr><th scope="col">Time</th>@if ($person)<th scope="col">Who</th>@endif<th scope="col">What</th>@if ($site)<th scope="col">Website</th>@endif<th scope="col">From</th></tr></thead>
            <tbody>
                @foreach ($items as $item)
                    <tr>
                        <td class="when" data-label="Time"><x-when :time="$item->updated_at" /></td>
                        @if ($person)
                            <td data-label="Who">
                                @if ($item->admin)
                                    <a href="{{ route('admin.users.show', $item->admin) }}">{{ $item->admin->name }}</a> <span class="mini">Admin</span>
                                    @if ($item->user)<span class="quiet sub">for <a href="{{ route('admin.users.show', $item->user) }}">{{ $item->user->name }}</a></span>@endif
                                @elseif ($item->user)
                                    <a href="{{ route('admin.users.show', $item->user) }}">{{ $item->user->name }}</a>@if ($item->user->is_admin) <span class="mini">Admin</span>@endif
                                @else
                                    <span class="quiet">Unknown</span>
                                @endif
                            </td>
                        @endif
                        <td data-label="What"><span class="kind kind--{{ $item->group() }}" title="{{ App\Models\Activity::GROUPS[$item->group()] }}"></span><span dir="auto">{{ $item->text() }}</span>@if ($item->times > 1) <span class="mini">{{ $item->times }} times</span>@endif @if (! $person && $item->admin)<span class="quiet sub">by {{ $item->admin->name }} (admin)</span>@endif</td>
                        @if ($site)<td data-label="Website" @class(['is-empty' => ! $item->site])>@if ($item->site)<a class="address" href="{{ route('admin.websites.show', $item->site_id) }}">{{ $item->site->subdomain }}</a>@else<span class="quiet">–</span>@endif</td>@endif
                        <td data-label="From" @class(['is-empty' => ! $item->ip])>@if ($item->ip)<span class="when">{{ $item->ip }}</span><span class="quiet sub">{{ $item->from() }}</span>@else<span class="quiet">Not recorded then</span>@endif</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
