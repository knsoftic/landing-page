@props(['title' => null])
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title.' · HiringPost' : 'HiringPost: your own website address' }}</title>
    <meta name="description" content="Request your own address on {{ config('sites.root_domain') }}. We review every request before it goes live.">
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
                    @if (auth()->user()->is_admin)
                        <a href="{{ route('admin.requests.index') }}" @if (request()->routeIs('admin.*')) aria-current="page" @endif>Requests</a>
                    @endif
                    <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard')) aria-current="page" @endif>My addresses</a>
                    <form method="post" action="{{ route('logout') }}">
                        @csrf
                        <button class="nav__button" type="submit">Log out</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Log in</a>
                @endauth
            </nav>
        </div>
    </header>

    <main id="main" class="container" tabindex="-1">
        @if (session('status'))
            <p class="notice notice--success" role="status">{{ session('status') }}</p>
        @endif
        @error('review')
            <p class="notice notice--error" role="alert">{{ $message }}</p>
        @enderror

        {{ $slot }}
    </main>

    <footer class="container site-footer">
        <p>&copy; {{ date('Y') }} HiringPost</p>
    </footer>
    @stack('scripts')
</body>
</html>
