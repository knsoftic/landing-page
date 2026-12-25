<x-layout title="Domain checker" panel>
    <div class="page-head"><h1>Domain checker</h1></div>

    <form class="window window--row" method="get">
        <x-address-bar name="name" label="Name to check" :value="$name" :problem="$problem">
            <button class="button" type="submit">Check</button>
        </x-address-bar>
    </form>

    @if ($name !== '' && ! $problem)
        <section class="card result" aria-labelledby="result-title">
            <div class="request__head">
                <h2 id="result-title" class="address">{{ $name }}.{{ config('sites.root_domain') }}</h2>
                <span class="badge badge--approved">Free</span>
            </div>
            <a class="button" href="{{ route('services.create', ['name' => $name]) }}">Order this name</a>
        </section>
    @elseif ($suggestions)
        <section class="result" aria-labelledby="result-title">
            <h2 id="result-title">These names are free</h2>
            <ul class="request-list">
                @foreach ($suggestions as $option)
                    <li class="card request__head">
                        <strong class="address">{{ $option }}.{{ config('sites.root_domain') }}</strong>
                        <a class="button button--quiet" href="{{ route('services.create', ['name' => $option]) }}" aria-label="Order {{ $option }}.{{ config('sites.root_domain') }}">Order</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</x-layout>
