<x-layout title="Forgot your password">
    <div class="narrow">
        <h1>Forgot your password?</h1>
        <form class="card" method="post" action="{{ route('password.email') }}">
            @csrf
            <x-field name="email" label="Email" type="email" hint="We send you a link to choose a new password. It works for 1 hour." autocomplete="username" autofocus />
            <button class="button button--wide" type="submit">Send the link</button>
        </form>
        <p class="form-note"><a href="{{ route('login') }}">Back to log in</a></p>
    </div>
</x-layout>
