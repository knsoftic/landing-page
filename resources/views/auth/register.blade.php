<x-layout title="Create account">
    <div class="narrow narrow--form">
        <h1>Create your account</h1>
        @if ($wanted)
            <p>You picked <strong class="address">{{ $wanted }}.{{ config('sites.root_domain') }}</strong>. You can order it as soon as your email is confirmed.</p>
        @endif
        <form class="card" method="post" action="{{ route('register') }}">
            @csrf
            <div class="field-row">
                <x-field name="name" label="Your name" autocomplete="name" maxlength="100" />
                <x-field name="phone" label="Phone" type="tel" autocomplete="tel" maxlength="30" optional />
            </div>
            <x-field name="email" label="Email" type="email" autocomplete="email" maxlength="255" hint="We send a link here to confirm it." />
            <x-field name="password" label="Create a password" type="password" autocomplete="new-password" minlength="8" maxlength="72" hint="At least 8 characters." />
            <button class="button button--wide" type="submit">Create account</button>
        </form>
        <p class="form-note">Already have an account? <a href="{{ route('login') }}">Log in</a></p>
    </div>
</x-layout>
