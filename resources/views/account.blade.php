<x-layout title="Account" panel>
    <div class="page-head"><h1>Account</h1></div>
    <div class="stack">
        @unless ($user->hasVerifiedEmail())
            <form class="card" method="post" action="{{ route('verification.send') }}">
                @csrf
                <h2>Confirm your email</h2>
                <p>
                    {{ $user->email }} is not confirmed yet.
                    @if ($user->is_admin)
                        Until it is, you get no emails about new requests, and "Forgot your password?" does not work for this account.
                    @endif
                    If this is not your real email, change it below first.
                </p>
                <button class="button button--quiet" type="submit">Send a confirmation link</button>
            </form>
        @endunless

        <form class="card" method="post" action="{{ route('account.email') }}">
            @csrf
            @method('put')
            <h2>Email</h2>
            <x-field name="email" label="Email" type="email" :value="$user->email" autocomplete="email" />
            <x-field name="your_password" label="Your password" type="password" autocomplete="current-password" />
            <button class="button" type="submit">Change email</button>
        </form>

        <form class="card" method="post" action="{{ route('account.password') }}">
            @csrf
            @method('put')
            <h2>Password</h2>
            <x-field name="current_password" label="Current password" type="password" autocomplete="current-password" />
            <x-field name="password" label="New password" type="password" hint="At least 8 characters." autocomplete="new-password" />
            <x-field name="password_confirmation" label="New password again" type="password" autocomplete="new-password" />
            <button class="button" type="submit">Change password</button>
        </form>
    </div>
</x-layout>
