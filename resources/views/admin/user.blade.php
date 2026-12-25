@use('App\Support\Visitor')
<x-admin-layout :title="$user->name">
    <p class="crumb"><a href="{{ route('admin.users.index') }}">Users</a></p>
    <div class="page-head person-head">
        <div class="person"><x-avatar :name="$user->name" /><div class="people__text"><h1>{{ $user->name }}</h1><p class="person-head__line"><span class="address">{{ $user->email }}</span> <x-user-badge :user="$user" /></p></div></div>
        @unless ($user->is_admin)
            <div class="button-row">
                @unless ($user->disabled_at)
                    <form method="post" action="{{ route('admin.users.login-as', $user) }}">@csrf<button class="button" type="submit"><x-icon name="login" />Log in as this user</button></form>
                @endunless
                @if ($user->disabled_at)
                    <form method="post" action="{{ route('admin.users.enable', $user) }}">@csrf<button class="button" type="submit">Switch the account on</button></form>
                @endif
                @unless ($user->hasVerifiedEmail())
                    <form method="post" action="{{ route('admin.users.confirm', $user) }}">@csrf<button class="button button--quiet" type="submit">Confirm by hand</button></form>
                @endunless
            </div>
        @endunless
    </div>
    @if ($user->disabled_at)
        <p class="notice notice--error">Switched off since <x-when :time="$user->disabled_at" />. This person cannot log in, and the websites are offline.@if ($user->disabled_note) Your note: {{ $user->disabled_note }}@endif</p>
    @endif

    <dl class="card fact-row">
        <div><dt>Joined</dt><dd><x-when :time="$user->created_at" /></dd></div>
        <div><dt>Email confirmed</dt><dd><x-when :time="$user->email_verified_at" none="Not yet" /></dd></div>
        <div><dt>Last seen</dt><dd><x-when :time="$user->last_seen_at" none="Not recorded yet" /></dd></div>
        <div><dt>Last device</dt><dd>@if ($user->last_agent){{ Visitor::device($user->last_agent) }}, {{ Visitor::browser($user->last_agent) }}, {{ Visitor::system($user->last_agent) }}@else<span class="quiet">Not recorded yet</span>@endif</dd></div>
        <div><dt>Last IP address</dt><dd>{{ $user->last_ip ?? '–' }}</dd></div>
        <div><dt>Logins</dt><dd>{{ $logins }}</dd></div>
        <div><dt>Phone</dt><dd>@if ($user->phone)<a href="tel:{{ preg_replace('/[^0-9+]/', '', $user->phone) }}">{{ $user->phone }}</a>@else – @endif</dd></div>
        <div><dt>Has paid</dt><dd>{{ $paid ? implode(' + ', $paid) : 'Nothing' }}</dd></div>
    </dl>

    <section class="card wide" aria-labelledby="websites">
        <h2 id="websites">Websites</h2>
        @if ($sites->isEmpty())
            <p class="quiet">No websites yet.</p>
        @else
            <div class="table-box"><table class="rows table--middle">
                <thead><tr><th scope="col">Address</th><th scope="col">Status</th><th scope="col">Design</th><th scope="col">Last published</th><th scope="col" class="number">Views, 30 days</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
                <tbody>
                    @foreach ($sites as $site)
                        <tr>
                            <th scope="row"><a class="address" href="{{ route('admin.websites.show', $site) }}">{{ $site->address() }}</a></th>
                            <td data-label="Status"><x-site-badge :site="$site" /></td>
                            <td data-label="Design"><x-design-name :site="$site" /></td>
                            <td data-label="Last published" class="when"><x-when :time="$site->published_at" /></td>
                            <td data-label="Views, 30 days" class="number">{{ number_format($site->views_count) }}</td>
                            <td class="row-actions">
                                @unless ($user->is_admin || $user->disabled_at)
                                    <form method="post" action="{{ route('admin.users.login-as', $user) }}">@csrf<input type="hidden" name="site" value="{{ $site->id }}"><input type="hidden" name="open" value="builder"><button class="button button--quiet button--small" type="submit" aria-label="Open the builder of {{ $site->address() }}">Open builder</button></form>
                                @endunless
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="card wide" aria-labelledby="orders">
        <h2 id="orders">Names and payments</h2>
        @if ($orders->isEmpty())
            <p class="quiet">This person has not asked for a name yet.</p>
        @else
            <div class="table-box"><table class="rows">
                <thead><tr><th scope="col">Name</th><th scope="col">Status</th><th scope="col">Asked for</th><th scope="col">Price</th><th scope="col">Payment</th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr>
                            <th scope="row" class="address">{{ $order->address() }}</th>
                            <td data-label="Status"><a href="{{ route('admin.requests.index', ['status' => $order->status->value, 'q' => $order->subdomain]) }}"><x-status-badge :status="$order->status" /></a></td>
                            <td data-label="Asked for" class="when"><x-when :time="$order->created_at" /></td>
                            <td data-label="Price">{{ $order->price ? $order->priceText() : 'Free' }}</td>
                            <td data-label="Payment">@forelse ($order->payments as $payment)<span class="sub">{{ $payment->method }}, {{ $payment->reference }} <span class="quiet">({{ ['waiting' => 'not checked yet', 'accepted' => 'received', 'refused' => 'not found'][$payment->status] }})</span></span>@empty – @endforelse</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>

    <section class="card wide" id="activity" aria-labelledby="activity-title">
        <h2 id="activity-title">Everything this person did</h2>
        <x-activity-table :items="$activity" :person="false" />
        <x-pager :items="$activity" />
    </section>

    @unless ($user->is(auth()->user()))
        <section class="card wide" aria-labelledby="manage">
            <h2 id="manage">Manage this account</h2>
            <div class="manage">
                @unless ($user->is_admin)
                    <details class="reject" @if ($errors->hasAny(['name', 'email', 'phone'])) open @endif>
                        <summary class="button button--quiet">Change name, email or phone</summary>
                        <form method="post" action="{{ route('admin.users.update', $user) }}">
                            @csrf
                            @method('put')
                            <x-field name="name" label="Name" :value="$user->name" autocomplete="off" />
                            <x-field name="email" label="Email" type="email" :value="$user->email" hint="A new email has to be confirmed again." autocomplete="off" />
                            <x-field name="phone" label="Phone" :value="$user->phone" optional autocomplete="off" />
                            <button class="button" type="submit">Save</button>
                        </form>
                    </details>
                    @unless ($user->disabled_at)
                        <form method="post" action="{{ route('admin.users.reset', $user) }}">@csrf<button class="button button--quiet" type="submit">Send a link for a new password</button></form>
                    @endunless
                @endunless
                @if ($user->is_admin || ($user->hasVerifiedEmail() && ! $user->disabled_at))
                    <details class="reject" @if ($errors->rights->any()) open @endif>
                        <summary class="button button--quiet">{{ $user->is_admin ? 'Take away the admin rights' : 'Make this user an admin' }}</summary>
                        <form method="post" action="{{ route('admin.users.rights', $user) }}">
                            @csrf
                            @method('put')
                            <input type="hidden" name="admin" value="{{ $user->is_admin ? 0 : 1 }}">
                            <p>{{ $user->is_admin ? 'This person will only see the own websites.' : 'An admin can see and change everything here, like you.' }}</p>
                            <div class="field">
                                <label for="your_password">Your own password</label>
                                <input id="your_password" name="your_password" type="password" autocomplete="current-password" required @error('your_password', 'rights') aria-invalid="true" @enderror>
                                @error('your_password', 'rights')<p class="field__error">{{ $message }}</p>@enderror
                            </div>
                            <button class="button" type="submit">{{ $user->is_admin ? 'Take the rights away' : 'Make admin' }}</button>
                        </form>
                    </details>
                @endif
                @unless ($user->is_admin)
                    @unless ($user->disabled_at)
                        <details class="reject">
                            <summary class="button button--quiet button--warn">Switch the account off</summary>
                            <form method="post" action="{{ route('admin.users.disable', $user) }}">
                                @csrf
                                <p>This person is logged out everywhere and cannot log in. The websites go offline. Nothing is deleted, and you can switch it on again.</p>
                                <label for="note">Note <span class="field__optional">(optional, only admins see it)</span></label>
                                <textarea id="note" name="note" rows="2" maxlength="300"></textarea>
                                <button class="button button--danger" type="submit">Switch off</button>
                            </form>
                        </details>
                    @endunless
                    <details class="reject" @if ($errors->delete->any()) open @endif>
                        <summary class="button button--quiet button--warn">Delete the account</summary>
                        <form method="post" action="{{ route('admin.users.destroy', $user) }}">
                            @csrf
                            @method('delete')
                            <p>This deletes the account{{ $sites->isNotEmpty() ? ', '.$sites->count().' '.Str::plural('website', $sites->count()).' with all pages, pictures, products and customer orders' : '' }}, the payments and the log of this person. <strong>It cannot be undone.</strong></p>
                            <div class="field">
                                <label for="confirm_email">Type {{ $user->email }} to delete it</label>
                                <input id="confirm_email" name="confirm_email" autocomplete="off" autocapitalize="none" spellcheck="false" required @error('confirm_email', 'delete') aria-invalid="true" @enderror>
                                @error('confirm_email', 'delete')<p class="field__error">{{ $message }}</p>@enderror
                            </div>
                            <button class="button button--danger" type="submit">Delete for good</button>
                        </form>
                    </details>
                @endunless
            </div>
        </section>
    @endunless
</x-admin-layout>
