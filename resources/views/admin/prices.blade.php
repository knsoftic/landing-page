@php
    use App\Support\Money;
    use App\Support\NamePrice;

    $sign = Money::CURRENCIES[$settings['currency']][0];
    $rows = old('methods', $settings['methods']);
    // Always one empty row to fill in.
    $count = min(NamePrice::MAX_METHODS, max(2, count(array_filter($rows, fn ($row) => implode('', array_map(strval(...), $row)) !== '')) + 1));
@endphp
<x-admin-layout title="Prices and payment">
    <div class="page-head"><h1>Prices and payment</h1></div>
    @if (! $settings['on'])
        <p class="notice notice--wait">Names cost nothing at the moment. Check the prices, add an account that customers pay to, and switch it on.</p>
    @endif
    @if ($errors->any())<p class="notice notice--error" role="alert">Not saved yet. Please look at the marked fields.</p>@endif
    <form class="card prices" method="post" action="{{ route('admin.prices.update') }}">
        @csrf
        @method('put')
        <x-check name="on" label="Names cost money" :checked="$settings['on']" hint="New customers pay before they get their name. Orders that are already waiting stay as they are." />
        <h2>Price of a name</h2>
        <p class="quiet">People pay once. Numbers and hyphens count as letters. 0 means the name costs nothing.</p>
        <x-pick name="currency" label="Currency" :value="$settings['currency']" :options="array_map(fn ($row) => $row[1].' ('.$row[0].')', Money::CURRENCIES)" />
        <div class="price-steps">
            @foreach ($labels as $from => $label)
                <div class="field">
                    <label for="step-{{ $from }}">{{ $label }}</label>
                    <div class="with-sign"><span aria-hidden="true">{{ $sign }}</span><input id="step-{{ $from }}" name="steps[{{ $from }}]" value="{{ old("steps.{$from}", Money::plain($settings['steps'][$from] ?? 0)) }}" inputmode="decimal" maxlength="12" autocomplete="off" @error("steps.{$from}") aria-invalid="true" @enderror></div>
                    @error("steps.{$from}")<p class="field__error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>
        <h2>Where customers pay</h2>
        <p class="quiet">For example JazzCash, Easypaisa or your bank. Customers see this on their payment page. Empty a row to remove it, and save to get another one.</p>
        @for ($i = 0; $i < $count; $i++)
            <fieldset class="method">
                <legend class="visually-hidden">Payment method {{ $i + 1 }}</legend>
                @foreach (['name' => ['Method', 60, 'JazzCash'], 'holder' => ['Account name', 80, ''], 'number' => ['Account number or IBAN', 60, ''], 'note' => ['Note for the customer', 300, '']] as $key => [$label, $most, $example])
                    <div class="field">
                        <label for="method-{{ $i }}-{{ $key }}">{{ $label }}@if ($key === 'note') <span class="field__optional">(optional)</span>@endif</label>
                        <input id="method-{{ $i }}-{{ $key }}" name="methods[{{ $i }}][{{ $key }}]" value="{{ $rows[$i][$key] ?? '' }}" maxlength="{{ $most }}" placeholder="{{ $i === 0 ? $example : '' }}" autocomplete="off" dir="auto">
                    </div>
                @endforeach
                @error("methods.{$i}")<p class="field__error">{{ $message }}</p>@enderror
            </fieldset>
        @endfor
        <button class="button" type="submit">Save</button>
    </form>
</x-admin-layout>
