<x-layout title="Choose a new password">
    <div class="narrow">
        <h1>Choose a new password</h1>
        <form class="card" method="post" action="{{ route('password.store') }}">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <x-field name="email" label="Email" type="email" :value="$email" autocomplete="username" readonly />
            <x-field name="password" label="New password" type="password" hint="At least 8 characters." autocomplete="new-password" autofocus />
            <x-field name="password_confirmation" label="New password again" type="password" autocomplete="new-password" />
            <button class="button button--wide" type="submit">Save password</button>
        </form>
        <p class="form-note"><a href="{{ route('password.request') }}">Ask for a new link</a></p>
    </div>
</x-layout>
