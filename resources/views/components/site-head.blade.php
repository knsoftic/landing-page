@props(['site', 'title'])
<div class="page-head page-head--site">
    <div>
        <h1>{{ $title }}</h1>
        <p class="address"><a href="{{ $site->url() }}">{{ $site->address() }}</a></p>
    </div>
    <a class="button button--quiet" href="{{ route('builder.show', $site) }}">Open page builder</a>
</div>
<nav class="tabs" aria-label="This website">
    @foreach (['analytics' => 'Analytics'] as $route => $label)
        <a href="{{ route($route, $site) }}" @if (request()->routeIs($route, $route.'.*')) aria-current="page" @endif>{{ $label }}</a>
    @endforeach
</nav>
