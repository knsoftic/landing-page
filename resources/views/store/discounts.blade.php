@use('App\Support\Money')
<x-layout :title="'Discounts of '.$site->address()" panel>
    <x-site-head :site="$site" title="Discounts" />
    <div class="stack stack--page">
        @if ($discounts->isNotEmpty())
            <ul class="request-list">
                @foreach ($discounts as $discount)
                    @php
                        $over = $discount->ends_on && $discount->ends_on->toDateString() < now(config('sites.time_zone'))->toDateString();
                        $full = $discount->limit !== null && $discount->used >= $discount->limit;
                    @endphp
                    <li class="card service">
                        <div class="request__head">
                            <h2>{{ $discount->code }}</h2>
                            <span class="badge badge--{{ $discount->is_active && ! $over && ! $full ? 'approved' : 'rejected' }}">{{ ! $discount->is_active ? 'Off' : ($over ? 'Over' : ($full ? 'Used up' : 'Works')) }}</span>
                        </div>
                        <p>{{ $discount->valueText($currency) }} off{{ $discount->minimum ? ' from '.Money::format($discount->minimum, $currency) : '' }}{{ $discount->ends_on ? ', until '.$discount->ends_on->format('j F Y') : '' }}.
                            Used {{ $discount->used }}{{ $discount->limit ? ' of '.$discount->limit : '' }} {{ Str::plural('time', $discount->limit ?? $discount->used) }}.</p>
                        <div class="request__actions">
                            <form method="post" action="{{ route('store.discounts.update', [$site, $discount]) }}">@csrf @method('put')<button class="button button--quiet" type="submit" aria-label="Switch {{ $discount->code }} {{ $discount->is_active ? 'off' : 'on' }}">Switch {{ $discount->is_active ? 'off' : 'on' }}</button></form>
                            <x-ask :action="route('store.discounts.destroy', [$site, $discount])" :about="$discount->code" text="Customers cannot use this code any more." />
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
        <form class="card" method="post" action="{{ route('store.discounts.store', $site) }}">
            @csrf
            <div><h2>New code</h2><p class="quiet">Customers type it in the cart and pay less.</p></div>
            <x-field name="code" label="Code" maxlength="30" autocomplete="off" autocapitalize="characters" placeholder="EID10" />
            <div class="field-row">
                <x-pick name="type" label="Kind" :options="['percent' => 'Percent of the products', 'amount' => 'Fixed amount in '.Money::CURRENCIES[$currency][0]]" />
                <x-field name="value" label="How much" inputmode="decimal" maxlength="14" autocomplete="off" hint="10 means 10% or an amount of 10." />
            </div>
            <div class="field-row">
                <x-field name="minimum" :label="'Smallest order in '.Money::CURRENCIES[$currency][0]" optional inputmode="decimal" maxlength="14" autocomplete="off" />
                <x-field name="limit" label="How often it works" type="number" min="1" optional hint="For all customers together." />
            </div>
            <x-field name="ends_on" label="Last day" type="date" optional />
            <button class="button" type="submit">Add code</button>
        </form>
    </div>
</x-layout>
