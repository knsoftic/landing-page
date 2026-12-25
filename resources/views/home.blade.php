<x-layout>
    <div class="hero">
        <div class="hero__text">
            <h1>Your own website, on {{ config('sites.root_domain') }}</h1>
            <p class="lead">Create an account, pick a name, and manage your website from your own panel.</p>
            <ol class="steps">
                <li><strong>Create your account.</strong> Confirm your email and your panel opens.</li>
                <li><strong>Check a name and order it.</strong> You see right away whether you can have it. We review every order by hand.</li>
                <li><strong>Build your website.</strong> Pick a design, change the texts, pictures and colors, then publish.</li>
            </ol>
        </div>

        <form class="window" method="get" action="{{ route(auth()->check() ? 'services.create' : 'register') }}" aria-label="Check a name">
            <x-address-bar name="name" label="Which name do you want?" />
            <div class="window__body">
                <button class="button button--wide" type="submit">{{ auth()->check() ? 'Order this name' : 'Create my account' }}</button>
                @guest
                    <p class="form-note">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
                @endguest
            </div>
        </form>
    </div>
    <x-price-list :list="App\Support\NamePrice::list()" class="card price-list--home" />
</x-layout>
