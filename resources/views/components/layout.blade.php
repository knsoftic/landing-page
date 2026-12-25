@props(['title' => null, 'panel' => false])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · HiringPost' : 'HiringPost: your own website address' }}</title>
    <meta name="description" content="Create an account, pick your own address on {{ config('sites.root_domain') }} and manage it from your panel.">
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=schibsted-grotesk:400,500,600,700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
    <a class="skip-link" href="#main">Skip to content</a>
    <header class="site-header">
        <div class="container site-header__row">
            <a class="logo" href="{{ route('home') }}">
                <span class="logo__mark" aria-hidden="true"></span>HiringPost
            </a>
            <nav class="nav" aria-label="Main">
                @auth
                    @unless ($panel)
                        <a href="{{ route('dashboard') }}">My panel</a>
                    @endunless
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
    @else
        <main id="main" class="container" tabindex="-1">
            <x-notices />
            {{ $slot }}
        </main>
    @endif

    <footer class="container site-footer">
        <p>&copy; {{ date('Y') }} HiringPost</p>
    </footer>
    <script>
        // A second press of the same button does not send the form again.
        document.addEventListener('submit', (event) => {
            if (event.target.dataset.sent) return event.preventDefault();
            event.target.dataset.sent = 'yes';
            event.submitter?.setAttribute('aria-disabled', 'true');
        });
        window.addEventListener('pageshow', () => document.querySelectorAll('form[data-sent]').forEach((form) => {
            delete form.dataset.sent;
            form.querySelector('[aria-disabled]')?.removeAttribute('aria-disabled');
        }));
    </script>
    @stack('scripts')
</body>
</html>
