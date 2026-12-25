@if (session()->has('admin_id'))
    <form {{ $attributes->class('viewing-as') }} method="post" action="{{ route('login-as.stop') }}">
        @csrf
        <span>You are using the account of <strong>{{ auth()->user()->name }}</strong></span>
        <button type="submit">Back to admin</button>
    </form>
@endif
