@props(['site', 'title'])
@php
    // Name of the page => [text, other pages that belong to it]
    $tabs = ['analytics' => ['Analytics', 'analytics'], 'store.show' => ['Store', 'store.show']];
    if ($site->store !== null) {
        $tabs += [
            'store.orders.index' => ['Orders', 'store.orders.*'],
            'store.products.index' => ['Products', 'store.products.*'],
            'store.discounts.index' => ['Discounts', 'store.discounts.*'],
            'store.customers' => ['Customers', 'store.customers'],
            'store.settings' => ['Store settings', 'store.settings'],
        ];
        $new = $site->orders()->where('status', 'new')->count();
    }
@endphp
<div class="page-head page-head--site">
    <div>
        <h1>{{ $title }}</h1>
        <p class="address"><a href="{{ $site->url() }}">{{ $site->address() }}</a></p>
    </div>
    @if ($slot->isEmpty())
        <a class="button button--quiet" href="{{ route('builder.show', $site) }}">Open page builder</a>
    @else
        {{ $slot }}
    @endif
</div>
<nav class="tabs tabs--site" aria-label="This website">
    @foreach ($tabs as $route => [$label, $pages])
        <a href="{{ route($route, $site) }}" @if (request()->routeIs($pages)) aria-current="page" @endif>{{ $label }}@if ($route === 'store.orders.index' && $new) <span class="tabs__count">{{ $new }}<span class="visually-hidden"> new</span></span>@endif</a>
    @endforeach
</nav>
