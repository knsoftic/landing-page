@props(['title'])
@php
    $waiting = App\Models\SubdomainRequest::pending()->count();
    // Heading => [route => [text, icon, pages that belong to it]]
    $groups = [
        '' => ['admin.overview' => ['Overview', 'dashboard', 'admin.overview'], 'admin.requests.index' => ['Requests', 'requests', 'admin.requests.*']],
        'Manage' => [
            'admin.users.index' => ['Users', 'users', 'admin.users.*'],
            'admin.websites.index' => ['Websites', 'websites', 'admin.websites.*'],
            'admin.templates' => ['Templates', 'templates', 'admin.templates'],
            'admin.activity' => ['Activity', 'activity', 'admin.activity'],
        ],
        'Settings' => [
            'admin.prices.edit' => ['Prices and payment', 'prices', 'admin.prices.*'],
            'admin.email.edit' => ['Email settings', 'email', 'admin.email.*'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ $title }} · HiringPost Admin</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=schibsted-grotesk:400,500,600,700&display=swap">
    @foreach (['app', 'admin'] as $sheet)
        <link rel="stylesheet" href="{{ asset("css/{$sheet}.css") }}?v={{ filemtime(public_path("css/{$sheet}.css")) }}">
    @endforeach
</head>
<body class="admin">
    <a class="skip-link" href="#main">Skip to content</a>
    <aside class="side" id="side">
        <a class="side__logo" href="{{ route('admin.overview') }}"><span class="logo__mark" aria-hidden="true"></span>HiringPost <span class="side__tag">Admin</span></a>
        <nav aria-label="Admin">
            @foreach ($groups as $heading => $links)
                <div class="side__group">
                    @if ($heading)<p>{{ $heading }}</p>@endif
                    @foreach ($links as $route => [$text, $icon, $pages])
                        <a href="{{ route($route) }}" @if (request()->routeIs($pages)) aria-current="page" @endif><x-icon :name="$icon" />{{ $text }}@if ($route === 'admin.requests.index' && $waiting)<span class="side__count">{{ $waiting }}<span class="visually-hidden"> waiting</span></span>@endif</a>
                    @endforeach
                </div>
            @endforeach
        </nav>
        <div class="side__foot">
            <a href="{{ route('dashboard') }}"><x-icon name="services" />My own websites</a>
            <a href="{{ route('account.edit') }}"><x-icon name="account" />My account</a>
        </div>
    </aside>
    <div class="admin__page">
        <header class="bar">
            <button class="bar__menu" type="button" aria-expanded="false" aria-controls="side"><x-icon name="menu" /><span class="visually-hidden">Menu</span></button>
            <form class="bar__search" method="get" action="{{ route('admin.users.index') }}" role="search">
                <x-icon name="domains" />
                <label class="visually-hidden" for="find">Search people by name, email, phone, website or IP address</label>
                <input id="find" name="q" type="search" placeholder="Name, email, phone, website or IP" value="{{ request()->routeIs('admin.users.index') ? request('q') : '' }}">
            </form>
            <span class="bar__me"><x-avatar :name="auth()->user()->name" /><span>{{ auth()->user()->name }}</span></span>
            <form method="post" action="{{ route('logout') }}">
                @csrf
                <button class="bar__out" type="submit">Log out</button>
            </form>
        </header>
        <main id="main" class="admin__main" tabindex="-1">
            <x-notices />
            {{ $slot }}
        </main>
    </div>
    <x-form-guard />
    <script>
        (() => {
            const menu = document.querySelector('.bar__menu');
            const open = (state) => { document.body.classList.toggle('side-open', state); menu.setAttribute('aria-expanded', state); };
            menu.addEventListener('click', () => open(!document.body.classList.contains('side-open')));
            document.addEventListener('keydown', (event) => { if (event.key === 'Escape') open(false); });
            document.querySelector('.admin__page').addEventListener('click', (event) => { if (!event.target.closest('.bar__menu')) open(false); });
        })();
    </script>
    @stack('scripts')
</body>
</html>
