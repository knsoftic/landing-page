@php
    use App\Models\Product;
    use App\Support\Money;

    $options = old('options', array_map(fn ($option) => ['name' => $option['name'], 'values' => implode(', ', $option['values'])], $product->options));
@endphp
<x-layout :title="$product->exists ? $product->name : 'New product'" panel>
    <x-site-head :site="$site" :title="$product->exists ? 'Change product' : 'New product'">
        @if ($product->exists && $product->is_active && $site->published_at && $site->shop())
            <a class="button button--quiet" href="{{ $site->url() }}/shop/{{ $product->slug }}">See it in the shop</a>
        @else
            <a class="button button--quiet" href="{{ route('store.products.index', $site) }}">All products</a>
        @endif
    </x-site-head>
    <div class="stack stack--page">
        @if ($errors->any())<p class="notice notice--error" role="alert">Not saved yet. Please look at the marked fields.</p>@endif
        <form class="card" id="product" method="post" action="{{ $product->exists ? route('store.products.update', [$site, $product]) : route('store.products.store', $site) }}">
            @csrf
            @if ($product->exists) @method('put') @endif
            <x-field name="name" label="Name" :value="$product->name" maxlength="120" dir="auto" />
            <div class="field">
                <span class="field__label" id="pictures-label">Pictures <span class="field__optional">(up to {{ Product::MAX_IMAGES }}, the first one is the main picture)</span></span>
                <ul class="product-pictures" data-pictures aria-labelledby="pictures-label"></ul>
                <div><button class="button button--quiet" type="button" data-choose>Add pictures</button></div>
                <noscript><p class="field__error">Switch on JavaScript to change the pictures.</p></noscript>
                @foreach (old('images', $product->images) as $image)<input type="hidden" name="images[]" value="{{ $image }}">@endforeach
                @error('images*')<p class="field__error">{{ $message }}</p>@enderror
            </div>
            <div class="field-row">
                <x-field name="price" :label="'Price in '.$sign" :value="$product->exists ? Money::plain($product->price) : ''" inputmode="decimal" maxlength="14" autocomplete="off" />
                <x-field name="old_price" :label="'Old price in '.$sign" :value="Money::plain($product->old_price)" optional inputmode="decimal" maxlength="14" autocomplete="off" hint="Crossed out next to the price, for an offer." />
            </div>
            <x-field name="description" label="Description" type="textarea" rows="6" :value="$product->description" optional maxlength="5000" dir="auto" />
            <div class="field-row">
                <x-field name="category" label="Category" :value="$product->category?->name" optional maxlength="60" list="category-list" autocomplete="off" dir="auto" hint="Choose one or write a new name." />
                <x-field name="stock" label="Pieces in stock" type="number" min="0" max="1000000" :value="$product->stock" optional hint="Goes down with every order. Empty means you do not count." />
            </div>
            <datalist id="category-list">@foreach ($categories as $category)<option value="{{ $category }}">@endforeach</datalist>
            <fieldset class="options">
                <legend>Choices for the customer <span class="field__optional">(optional)</span></legend>
                <p class="field__hint">For example Size with Small, Medium, Large. All choices have the same price.</p>
                @for ($i = 0; $i < Product::MAX_OPTIONS; $i++)
                    <div class="options__row">
                        <div class="field"><label for="option-{{ $i }}">Name</label><input id="option-{{ $i }}" name="options[{{ $i }}][name]" value="{{ $options[$i]['name'] ?? '' }}" maxlength="40" placeholder="{{ ['Size', 'Color', ''][$i] }}" dir="auto"></div>
                        <div class="field"><label for="values-{{ $i }}">Choices, with commas</label><input id="values-{{ $i }}" name="options[{{ $i }}][values]" value="{{ $options[$i]['values'] ?? '' }}" maxlength="600" placeholder="{{ ['Small, Medium, Large', 'Black, White', ''][$i] }}" dir="auto"></div>
                        @error("options.{$i}")<p class="field__error">{{ $message }}</p>@enderror
                    </div>
                @endfor
            </fieldset>
            <x-check name="is_active" label="Show in the shop" :checked="$product->is_active" />
            <button class="button" type="submit">{{ $product->exists ? 'Save product' : 'Add product' }}</button>
        </form>
        @if ($product->exists)
            <x-ask :action="route('store.products.destroy', [$site, $product])" label="Delete product" text="It disappears from your shop. Old orders still show it." />
        @endif
    </div>
    <dialog id="pictures" class="picture-box" aria-labelledby="pictures-title"></dialog>
    @push('scripts')
        <script type="application/json" id="picture-data">@json($pictures + ['token' => csrf_token()])</script>
        <script src="{{ asset('js/store.js') }}?v={{ filemtime(public_path('js/store.js')) }}" defer></script>
    @endpush
</x-layout>
