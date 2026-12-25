<x-admin-layout title="Email settings">
    <div class="page-head"><h1>Email settings</h1></div>
    <div class="stack">
        <p>
            @if ($smtp)
                Emails go out through <strong>{{ $smtp['host'] }}</strong> from <strong class="address">{{ $smtp['from'] }}</strong>.
            @else
                Emails go through the server itself. If they do not arrive, use an email account here.
            @endif
        </p>
        <form class="card" method="post" action="{{ route('admin.email.update') }}">
            @csrf
            @method('put')
            <x-field name="host" label="SMTP server" :value="$smtp['host'] ?? ''" hint="For example smtp.gmail.com or smtp.hostinger.com." autocomplete="off" autocapitalize="none" spellcheck="false" />
            <div class="field">
                <label for="port">Port</label>
                <select id="port" name="port">
                    @foreach ([587, 465, 2525] as $port)
                        <option @selected((int) old('port', $smtp['port'] ?? 587) === $port)>{{ $port }}</option>
                    @endforeach
                </select>
            </div>
            <x-field name="username" label="Username" :value="$smtp['username'] ?? ''" hint="Usually the full email address." autocomplete="off" autocapitalize="none" spellcheck="false" />
            <x-field name="smtp_password" label="Password" type="password" :optional="(bool) $smtp" :hint="$smtp ? 'Leave empty to keep the saved one.' : 'Gmail needs an app password here, not your normal one.'" autocomplete="new-password" />
            <x-field name="from" label="Send from" type="email" :value="$smtp['from'] ?? ''" hint="The address people see. Most services only allow your own address." autocomplete="off" />
            <button class="button" type="submit">Check and save</button>
        </form>
        @if ($smtp)
            <form method="post" action="{{ route('admin.email.destroy') }}">
                @csrf
                @method('delete')
                <button class="button button--quiet" type="submit">Remove this email account</button>
            </form>
        @endif
    </div>
</x-admin-layout>
