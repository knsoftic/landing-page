@use('App\Support\Money')
@use('App\Store\Samples')
<x-layout :title="'Store for '.$site->address()" panel>
    <x-site-head :site="$site" title="Store" />
    <div class="stack stack--page">
        <h2>Sell on your website</h2>
        <p class="lead">Your website gets a shop with a cart and orders. You add products and prices here, customers order without an account, and every order appears in this panel.</p>
        <form class="card" method="post" action="{{ route('store.open', $site) }}">
            @csrf
            <x-pick name="currency" label="Currency" value="PKR" :options="array_map(fn ($row) => $row[1].' ('.$row[0].')', Money::CURRENCIES)" />
            <x-pick name="samples" label="Products to start with" :options="['' => 'None, I add my own'] + Samples::SETS" hint="Sample products show you how the shop looks. You change or delete them later with one press." />
            <button class="button" type="submit">Open my store</button>
        </form>
    </div>
</x-layout>
