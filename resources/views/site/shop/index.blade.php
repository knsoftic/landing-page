<section class="sec sec--space-m">
    <div class="wrap shop">
        <h1 class="h h--l" dir="auto">{{ $category?->name ?? $r->say('Shop') }}</h1>
        @if ($categories->count() > 1)
            <nav class="chips" aria-label="{{ $r->say('Categories') }}">
                <a href="{{ $r->href('/shop') }}" @if (! $category) aria-current="page" @endif>{{ $r->say('Everything') }}</a>
                @foreach ($categories as $item)
                    <a href="{{ $r->href('/shop?category='.$item->slug) }}" @if ($category?->is($item)) aria-current="page" @endif dir="auto">{{ $item->name }}</a>
                @endforeach
            </nav>
        @endif
        @if ($products->isEmpty())
            <p>{{ $r->say('There is nothing here yet. Please come back soon.') }}</p>
        @else
            <ul class="goods goods--4">
                @foreach ($products as $product)
                    @include('site.shop.card')
                @endforeach
            </ul>
            @if ($products->hasPages())
                <nav class="chips" aria-label="{{ $r->say('Pages') }}">
                    @if ($products->previousPageUrl())<a href="{{ $products->previousPageUrl() }}">{{ $r->say('Back') }}</a>@endif
                    @if ($products->nextPageUrl())<a href="{{ $products->nextPageUrl() }}">{{ $r->say('More products') }}</a>@endif
                </nav>
            @endif
        @endif
    </div>
</section>
