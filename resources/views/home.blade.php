<x-layout>
    <div class="hero">
        <div class="hero__text">
            <h1>Your own website address, on {{ config('sites.root_domain') }}</h1>
            <p class="lead">Pick a name and send a request. We check every request by hand, and once yours is approved the address belongs to you.</p>
            <ol class="steps">
                <li><strong>Pick a name.</strong> You see right away whether it is free.</li>
                <li><strong>We review it.</strong> Log in any time to see the answer.</li>
                <li><strong>It is yours.</strong> The page builder for your address is on its way.</li>
            </ol>
        </div>

        @if ($pending)
            <section class="card" aria-labelledby="pending-title">
                <h2 id="pending-title">Your request is waiting for review</h2>
                <p>You asked for <strong class="address">{{ $pending->address() }}</strong> {{ $pending->created_at->diffForHumans() }}. You can send another request after we answer this one.</p>
                <a class="button" href="{{ route('dashboard') }}">See my request</a>
            </section>
        @else
            <form class="window" method="post" action="{{ route('requests.store') }}" aria-label="Request an address">
                @csrf
                <div class="window__bar">
                    <label for="subdomain">Choose your address</label>
                    <div class="address-bar" data-availability="{{ route('availability') }}">
                        <input id="subdomain" name="subdomain" type="text" value="{{ old('subdomain') }}" placeholder="yourname" required
                            maxlength="{{ config('sites.max_length') + strlen(config('sites.root_domain')) + 1 }}" autocomplete="off" autocapitalize="none" spellcheck="false"
                            aria-describedby="subdomain-status" @error('subdomain') aria-invalid="true" @enderror>
                        <span class="address-bar__root">.{{ config('sites.root_domain') }}</span>
                    </div>
                    <p id="subdomain-status" class="address-status" aria-live="polite" @error('subdomain') data-state="taken" @enderror>@error('subdomain'){{ $message }}@else{{ config('sites.min_length') }} to {{ config('sites.max_length') }} letters, numbers or hyphens.@enderror</p>
                </div>

                <div class="window__body">
                    <x-field name="purpose" label="What is the website for?" type="textarea" rows="3" maxlength="500" />
                    @guest
                        <div class="field-row">
                            <x-field name="name" label="Your name" autocomplete="name" maxlength="100" />
                            <x-field name="phone" label="Phone" type="tel" autocomplete="tel" maxlength="30" optional />
                        </div>
                        <div class="field-row">
                            <x-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" />
                            <x-field name="password" label="Create a password" type="password" autocomplete="new-password" minlength="8" maxlength="72" hint="At least 8 characters." />
                        </div>
                    @endguest
                    <button class="button button--wide" type="submit">Send request</button>
                    @guest
                        <p class="form-note">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
                    @endguest
                </div>
            </form>
        @endif
    </div>

    @push('scripts')
        <script src="{{ asset('js/address.js') }}?v={{ filemtime(public_path('js/address.js')) }}" defer></script>
    @endpush
</x-layout>
