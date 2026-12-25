<x-layout title="Users" panel>
    <div class="page-head"><h1>Users</h1></div>
    <ul class="request-list">
        @foreach ($users as $user)
            <li class="card service">
                <div class="request__head">
                    <h2 class="address">{{ $user->name }}</h2>
                    @if ($user->hasVerifiedEmail())
                        <span class="badge badge--approved">Confirmed</span>
                    @else
                        <span class="badge badge--pending">Email not confirmed</span>
                    @endif
                </div>
                <p class="request__person"><a href="mailto:{{ $user->email }}">{{ $user->email }}</a> @if ($user->phone)<span>{{ $user->phone }}</span>@endif</p>
                <p class="request__meta">{{ $user->is_admin ? 'Admin · ' : '' }}{{ $user->sites_count }} active {{ Str::plural('service', $user->sites_count) }} · joined {{ $user->created_at->diffForHumans() }}</p>
                @if (! $user->hasVerifiedEmail() && ! $user->is_admin)
                    <form method="post" action="{{ route('admin.users.confirm', $user) }}">
                        @csrf
                        <button class="button button--quiet" type="submit" aria-label="Confirm the email of {{ $user->name }}">Confirm by hand</button>
                    </form>
                @endif
            </li>
        @endforeach
    </ul>
    <x-pager :items="$users" />
</x-layout>
