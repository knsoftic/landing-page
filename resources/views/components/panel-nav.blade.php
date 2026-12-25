@php
    $groups = [
        '' => ['dashboard' => ['Dashboard', 'dashboard']],
        'Services' => ['services.index' => ['My services', 'services'], 'services.create' => ['New service', 'new']],
        'Domains' => ['domains' => ['Domain checker', 'domains']],
        'Settings' => ['account.edit' => ['Account', 'account']],
    ];
    if (auth()->user()->is_admin) {
        $groups['Admin'] = [
            'admin.requests.index' => ['Requests', 'requests'],
            'admin.users.index' => ['Users', 'users'],
            'admin.prices.edit' => ['Prices and payment', 'prices'],
            'admin.email.edit' => ['Email settings', 'email'],
        ];
    }
@endphp
<nav class="panel-nav" aria-label="Panel">
    <button class="panel-nav__toggle button button--quiet" type="button" aria-expanded="false" aria-controls="panel-links">Menu</button>
    <div id="panel-links" class="panel-nav__groups">
        @foreach ($groups as $heading => $links)
            <div class="panel-nav__group">
                @if ($heading)<p class="panel-nav__heading">{{ $heading }}</p>@endif
                @foreach ($links as $route => [$text, $icon])
                    <a href="{{ route($route) }}" @if (request()->routeIs($route)) aria-current="page" @endif><x-icon :name="$icon" />{{ $text }}</a>
                @endforeach
            </div>
        @endforeach
    </div>
</nav>
<script>
    // On phones the links start closed. Without JavaScript they stay visible.
    (() => {
        const nav = document.querySelector('.panel-nav');
        const toggle = nav.querySelector('.panel-nav__toggle');
        nav.classList.add('panel-nav--ready');
        toggle.addEventListener('click', () => {
            const open = nav.classList.toggle('panel-nav--open');
            toggle.setAttribute('aria-expanded', open);
        });
    })();
</script>
