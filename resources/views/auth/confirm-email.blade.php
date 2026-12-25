<x-layout title="Confirm your email" panel>
    <div class="page-head"><h1>Confirm your email</h1></div>
    <form class="card" method="post" action="{{ route('verification.send') }}">
        @csrf
        <p>We sent a link to <strong class="address">{{ $user->email }}</strong>. Open it to use your services and the domain checker.</p>
        <p class="form-note">Nothing there after a few minutes? Look in the spam folder, or send it again. Wrong address? <a href="{{ route('account.edit') }}">Change your email</a>.</p>
        <button class="button" type="submit">Send the link again</button>
    </form>
</x-layout>
