@php
    use App\Models\SiteImage;
    use App\Support\Money;
@endphp
<x-layout :title="'Products of '.$site->address()" panel>
    <x-site-head :site="$site" title="Products"><a class="button" href="{{ route('store.products.create', $site) }}">Add a product</a></x-site-head>
    <div class="stack stack--page">
        @if ($samples)
            <div class="notice notice--wait notice--row">
                <p>{{ $samples }} {{ Str::plural('product', $samples) }} {{ $samples === 1 ? 'is a sample' : 'are samples' }}. As soon as you change one, it is yours.</p>
                <x-ask :action="route('store.clear', $site)" label="Delete all samples" text="All sample products disappear from your store. Products you changed stay." />
            </div>
        @endif
        @if ($products->isEmpty() && $search === '')
            <p class="empty">Your store is empty. <a href="{{ route('store.products.create', $site) }}">Add your first product</a>, with a picture and a price.</p>
        @else
            <form class="search search--wide" method="get" role="search">
                <label class="visually-hidden" for="q">Search products</label>
                <input id="q" name="q" type="search" value="{{ $search }}" placeholder="Name of the product">
                <button class="button button--quiet" type="submit">Search</button>
            </form>
            @if ($products->isEmpty())
                <p class="empty">No product matches “{{ $search }}”.</p>
            @else
                <section class="card chart-card" aria-label="Products">
                    <div class="table-box" tabindex="0" role="region" aria-label="Products">
                        <table class="table--middle">
                            <thead><tr><th scope="col">Product</th><th scope="col">Category</th><th scope="col">In the shop</th><th scope="col" class="number">Stock</th><th scope="col" class="number">Price</th></tr></thead>
                            <tbody>
                                @foreach ($products as $product)
                                    <tr>
                                        <th scope="row"><a class="product-link" href="{{ route('store.products.edit', [$site, $product]) }}">@if ($product->image())<img src="{{ SiteImage::small($product->image()) }}" alt="" width="52" height="52" loading="lazy">@else<i></i>@endif<span dir="auto">{{ $product->name }}@if ($product->is_sample) <small>Sample</small>@endif</span></a></th>
                                        <td dir="auto">{{ $product->category?->name }}</td>
                                        <td><span class="badge badge--{{ ! $product->is_active ? 'rejected' : ($product->isSoldOut() ? 'pending' : 'approved') }}">{{ ! $product->is_active ? 'Hidden' : ($product->isSoldOut() ? 'Sold out' : 'Visible') }}</span></td>
                                        <td class="number">{{ $product->stock ?? 'Not counted' }}</td>
                                        <td class="number when">{{ $product->priceText($currency) }}@if ($product->percentOff())<br><s class="quiet">{{ Money::format($product->old_price, $currency) }}</s>@endif</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </section>
                <x-pager :items="$products" />
            @endif
        @endif
        @if ($categories->isNotEmpty())
            <section class="card chart-card" aria-labelledby="categories">
                <h2 id="categories">Categories</h2>
                <p class="quiet">Customers use them to find products. You make a new one by writing its name in a product.</p>
                <ul class="plain-list plain-list--forms">
                    @foreach ($categories as $category)
                        <li>
                            <form method="post" action="{{ route('store.categories.update', [$site, $category]) }}">
                                @csrf @method('put')
                                <label class="visually-hidden" for="category-{{ $category->id }}">Name of the category</label>
                                <input id="category-{{ $category->id }}" name="name" value="{{ $category->name }}" maxlength="60" required dir="auto">
                                <button class="button button--quiet" type="submit">Rename</button>
                            </form>
                            <span class="quiet">{{ $category->products_count }} {{ Str::plural('product', $category->products_count) }}</span>
                            <x-ask :action="route('store.categories.destroy', [$site, $category])" :about="$category->name" text="The products stay in your store, without a category." />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
</x-layout>
