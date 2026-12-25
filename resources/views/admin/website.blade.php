<x-admin-layout :title="$site->address()">
    <p class="crumb"><a href="{{ route('admin.websites.index') }}">Websites</a></p>
    <div class="page-head person-head">
        <div class="people__text">
            <h1 class="address">{{ $site->address() }}</h1>
            <p class="person-head__line"><span>Belongs to <a href="{{ route('admin.users.show', $site->user) }}">{{ $site->user->name }}</a></span> <x-site-badge :site="$site" /></p>
        </div>
        <div class="button-row">
            <a class="button" href="{{ $site->url() }}" target="_blank" rel="noopener">Open website</a>
            @unless ($site->user->is_admin || $site->user->disabled_at)
                @foreach (['builder' => 'Builder', 'analytics' => 'Analytics', 'store' => 'Store'] as $place => $label)
                    <form method="post" action="{{ route('admin.users.login-as', $site->user) }}">@csrf<input type="hidden" name="site" value="{{ $site->id }}"><input type="hidden" name="open" value="{{ $place }}"><button class="button button--quiet" type="submit" title="Opens it as {{ $site->user->name }}">{{ $label }}</button></form>
                @endforeach
            @endunless
        </div>
    </div>
    @if ($site->user->disabled_at)
        <p class="notice notice--error">Offline, because the account of {{ $site->user->name }} is switched off.</p>
    @elseif ($site->disabled_at)
        <p class="notice notice--error">Offline since <x-when :time="$site->disabled_at" />, because an admin switched it off.</p>
    @endif

    <dl class="card fact-row">
        <div><dt>Design</dt><dd><x-design-name :site="$site" /></dd></div>
        <div><dt>Name approved</dt><dd><x-when :time="$site->created_at" /></dd></div>
        <div><dt>Last published</dt><dd><x-when :time="$site->published_at" /></dd></div>
        <div><dt>Published</dt><dd>{{ $published }} {{ Str::plural('time', $published) }}</dd></div>
        <div><dt>Page views, 30 days</dt><dd>{{ number_format($site->views_count) }}</dd></div>
        <div><dt>Pages</dt><dd dir="auto">{{ $pages ? implode(', ', $pages) : 'None yet' }}</dd></div>
        <div><dt>Pictures and videos</dt><dd>{{ $site->images_count }} and {{ $site->videos_count }}</dd></div>
        <div><dt>Store</dt><dd>{{ $site->store === null ? 'No store' : ($site->storeSettings()['open'] ? 'Open' : 'Closed').', '.$site->products_count.' '.Str::plural('product', $site->products_count).', '.$site->orders_count.' '.Str::plural('order', $site->orders_count) }}</dd></div>
    </dl>

    <section class="card wide" id="activity" aria-labelledby="activity-title">
        <h2 id="activity-title">What happened on this website</h2>
        <x-activity-table :items="$activity" :site="false" />
        <x-pager :items="$activity" />
    </section>

    <section class="card wide" aria-labelledby="manage">
        <h2 id="manage">Manage this website</h2>
        <div class="manage">
            @if ($site->disabled_at)
                <form method="post" action="{{ route('admin.websites.enable', $site) }}">@csrf<button class="button" type="submit">Put it online again</button></form>
            @else
                <details class="reject">
                    <summary class="button button--quiet button--warn">Take the website offline</summary>
                    <form method="post" action="{{ route('admin.websites.disable', $site) }}">
                        @csrf
                        <p>Visitors read that the website is not available. The owner can still log in and sees that you switched it off. Nothing is deleted.</p>
                        <button class="button button--danger" type="submit">Take offline</button>
                    </form>
                </details>
            @endif
            <details class="reject" @if ($errors->delete->any()) open @endif>
                <summary class="button button--quiet button--warn">Delete the website</summary>
                <form method="post" action="{{ route('admin.websites.destroy', $site) }}">
                    @csrf
                    @method('delete')
                    <p>This deletes all pages, pictures, videos, products, customer orders and visits of this website, and the name becomes free. <strong>It cannot be undone.</strong></p>
                    <div class="field">
                        <label for="confirm_name">Type {{ $site->subdomain }} to delete it</label>
                        <input id="confirm_name" name="confirm_name" autocomplete="off" autocapitalize="none" spellcheck="false" required @error('confirm_name', 'delete') aria-invalid="true" @enderror>
                        @error('confirm_name', 'delete')<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                    <button class="button button--danger" type="submit">Delete for good</button>
                </form>
            </details>
        </div>
    </section>
</x-admin-layout>
