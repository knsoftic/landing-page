<x-site-page title="Page not found">
    @if ($site)
        <h1>This page does not exist</h1>
        <p class="lead"><a href="/">Go to {{ $site->address() }}</a></p>
    @else
        <h1>There is no website here</h1>
        <p class="lead">Nobody has this address yet. <a href="{{ config('app.url') }}">Request it</a> if you want it.</p>
    @endif
</x-site-page>
