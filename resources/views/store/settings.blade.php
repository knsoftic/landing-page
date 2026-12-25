@use('App\Support\Money')
@php $sign = Money::CURRENCIES[$settings['currency']][0]; @endphp
<x-layout :title="'Store settings of '.$site->address()" panel>
    <x-site-head :site="$site" title="Store settings" />
    <div class="stack stack--page">
        <form class="card" method="post" action="{{ route('store.update', $site) }}">
            @csrf @method('put')
            <x-check name="open" label="The store is open" :checked="$settings['open']" hint="When it is closed, visitors see neither products nor cart. Your orders stay here." />
            <x-pick name="currency" label="Currency" :value="$settings['currency']" :options="array_map(fn ($row) => $row[1].' ('.$row[0].')', Money::CURRENCIES)" hint="Prices keep their number, so check them after a change." />
            <h2>Delivery</h2>
            <div class="field-row">
                <x-field name="delivery" :label="'Price in '.$sign" :value="Money::plain($settings['delivery'])" inputmode="decimal" maxlength="14" autocomplete="off" hint="0 means free." />
                <x-field name="free_from" :label="'Free from an order of '.$sign" :value="Money::plain($settings['free_from'])" optional inputmode="decimal" maxlength="14" autocomplete="off" />
            </div>
            <h2>Payment</h2>
            <x-check name="cod" label="Cash on delivery" :checked="$settings['cod']" />
            <x-field name="transfer" label="Bank transfer, JazzCash or Easypaisa" type="textarea" rows="4" :value="$settings['transfer']" optional maxlength="600" dir="auto" hint="Write your bank, account name and number. Customers who choose a transfer see it after ordering. You mark the order as paid when the money has arrived." />
            <h2>Contact and texts</h2>
            <x-field name="whatsapp" label="WhatsApp number" type="tel" :value="$settings['whatsapp']" optional autocomplete="tel" placeholder="+92 300 1234567" hint="Customers can ask about a product or their order." />
            <x-field name="note" label="Text under every product" type="textarea" rows="3" :value="$settings['note']" optional maxlength="600" dir="auto" hint="For example how long delivery takes and how to send something back." />
            <x-check name="notify" label="Email me every new order" :checked="$settings['notify']" />
            <button class="button" type="submit">Save</button>
        </form>
    </div>
</x-layout>
