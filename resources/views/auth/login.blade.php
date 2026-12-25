<x-layout title="Log in">
    <div class="narrow">
        <h1>Log in</h1>
        <form class="card" method="post" action="{{ route('login') }}">
            @csrf
            <x-field name="email" label="Email" type="email" autocomplete="username" autofocus />
            <x-field name="password" label="Password" type="password" autocomplete="current-password" />
            <label class="checkbox"><input type="checkbox" name="remember" value="1" @checked(old('remember'))> Keep me logged in</label>
            <button class="button button--wide" type="submit">Log in</button>
        </form>
        <p class="form-note"><a href="{{ route('password.request') }}">Forgot your password?</a></p>
        <p class="form-note">No account yet? <a href="{{ route('register') }}">Create one</a></p>
    </div>
</x-layout>
