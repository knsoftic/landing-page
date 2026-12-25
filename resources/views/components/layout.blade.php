@props(['title' => null, 'panel' => false, 'home' => false])
@php($sheets = $panel ? ['app'] : ['app', 'front'])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · HiringPost' : 'HiringPost: your own website address' }}</title>
    <meta name="description" content="Create an account, pick your own address on {{ config('sites.root_domain') }} and manage it from your panel.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=schibsted-grotesk:400,500,600,700|tenor-sans:400&display=swap">
    @foreach ($sheets as $sheet)
        <link rel="stylesheet" href="{{ asset("css/{$sheet}.css") }}?v={{ filemtime(public_path("css/{$sheet}.css")) }}">
    @endforeach
    <meta name="theme-color" content="{{ $panel ? '#eef4f1' : '#061512' }}">
</head>
<body class="{{ $panel ? 'in-panel' : 'front' }}">
    <a class="skip-link" href="#main">Skip to content</a>
    <x-viewing-as />
    <header class="site-header">
        <div class="container site-header__row">
            <a class="logo" href="{{ route('home') }}">
                <span class="logo__mark" aria-hidden="true"></span>HiringPost
            </a>
            <nav class="nav" aria-label="Main">
                @if (! $panel)
                    <a class="nav__more" href="{{ route('home') }}#designs">Designs</a>
                    @if (App\Support\NamePrice::list())<a class="nav__more" href="{{ route('home') }}#prices">Prices</a>@endif
                @endif
                @auth
                    @unless ($panel)
                        <a @class(['nav__more' => auth()->user()->is_admin]) href="{{ route('dashboard') }}">My panel</a>
                    @endunless
                    @if (auth()->user()->is_admin)<a class="nav__main" href="{{ route('admin.overview') }}">Admin panel</a>@endif
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav__button" type="submit">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Log in</a>
                    <a class="nav__main" href="{{ route('register') }}">Create account</a>
                @endauth
            </nav>
        </div>
    </header>

    @if ($panel)
        <div class="container panel">
            <x-panel-nav />
            <main id="main" class="panel__main" tabindex="-1">
                <x-notices />
                {{ $slot }}
            </main>
        </div>
    @elseif ($home)
        <main id="main" tabindex="-1">
            {{ $slot }}
        </main>
    @else
        <x-passing still />
        <main id="main" class="container" tabindex="-1">
            <x-notices />
            {{ $slot }}
        </main>
    @endif

    <footer class="container site-footer">
        <p>&copy; {{ date('Y') }} HiringPost</p>
        @if ($home)
            <nav aria-label="Footer"><a href="{{ route('register') }}">Create account</a><a href="{{ route('login') }}">Log in</a></nav>
        @endif
    </footer>
    <x-form-guard />
    @stack('scripts')
</body>
</html>
