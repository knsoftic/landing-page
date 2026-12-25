@php
    $zone = config('sites.time_zone');
    $chosen = old('method', count($methods) === 1 ? $methods[0]['name'] : null);
@endphp
<x-layout :title="'Pay for '.$order->address()" panel>
    <div class="page-head"><h1>Pay for your name</h1></div>
    @if ($last?->status === 'refused')
        <p class="notice notice--error" role="alert">We could not find your payment with the number {{ $last->reference }}.{{ $last->note ? ' '.$last->note : '' }} Please check it and send it again.</p>
    @endif
    <div class="stack stack--pay">
        <section class="card bill" aria-label="Your order">
            <div><p class="quiet">Your name</p><p class="address"><strong>{{ $order->address() }}</strong></p></div>
            <div><p class="quiet">Price, paid once</p><p class="bill__price">{{ $order->priceText() }}</p></div>
            <p class="quiet bill__time">We keep this name for you until <time datetime="{{ $order->pay_until->toIso8601String() }}">{{ $order->pay_until->timezone($zone)->format('l, j F, H:i') }}</time> ({{ Str::of($zone)->after('/')->replace('_', ' ') }} time).</p>
        </section>

        @if (! $methods)
            <p class="notice notice--wait">We cannot take payments at the moment. Please come back a little later.</p>
        @else
            <form class="card" method="post" action="{{ route('orders.pay', $order) }}" enctype="multipart/form-data">
                @csrf
                <fieldset class="methods">
                    <legend><span class="step-number" aria-hidden="true">1</span> Send {{ $order->priceText() }} to one of these accounts, then select it</legend>
                    @foreach ($methods as $i => $method)
                        <div class="methods__one">
                            <label><input type="radio" name="method" value="{{ $method['name'] }}" required @checked($chosen === $method['name'])><strong dir="auto">{{ $method['name'] }}</strong></label>
                            <dl>
                                @if ($method['holder'] !== '')<div><dt>Account name</dt><dd dir="auto">{{ $method['holder'] }}</dd></div>@endif
                                <div><dt>Account number</dt><dd><span id="number-{{ $i }}">{{ $method['number'] }}</span> <button class="copy" type="button" data-copy="number-{{ $i }}" hidden>Copy<span class="visually-hidden"> the number of {{ $method['name'] }}</span></button></dd></div>
                            </dl>
                            @if ($method['note'] !== '')<p class="quiet" dir="auto">{{ $method['note'] }}</p>@endif
                        </div>
                    @endforeach
                    @error('method')<p class="field__error">{{ $message }}</p>@enderror
                </fieldset>
                <h2 class="pay-step"><span class="step-number" aria-hidden="true">2</span> Tell us about your payment</h2>
                <x-field name="reference" label="Transaction number" maxlength="60" autocomplete="off" autocapitalize="characters" spellcheck="false" hint="Also called TID or reference. It is in the message or receipt of your payment." />
                <x-field name="sender" label="Name on the account you paid from" maxlength="80" autocomplete="name" dir="auto" />
                <x-field name="receipt" label="Screenshot of the receipt" type="file" optional accept="image/jpeg,image/png,image/webp" hint="We find your payment faster with it." />
                <button class="button" type="submit">I have paid</button>
            </form>
        @endif
        <x-ask :action="route('orders.cancel', $order)" label="Cancel order" confirm="Yes, cancel" text="Somebody else can take this name then. Do not cancel if you have already paid." />
    </div>
    @push('scripts')
        <script>
            // Copies an account number, where the browser allows it.
            if (navigator.clipboard) for (const button of document.querySelectorAll('[data-copy]')) {
                button.hidden = false;
                button.addEventListener('click', async () => {
                    await navigator.clipboard.writeText(document.getElementById(button.dataset.copy).textContent);
                    const text = button.firstChild.textContent;
                    button.firstChild.textContent = 'Copied';
                    setTimeout(() => { button.firstChild.textContent = text; }, 1600);
                });
            }
        </script>
    @endpush
</x-layout>
