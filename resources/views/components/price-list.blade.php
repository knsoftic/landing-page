@props(['list'])
@if ($list)
    <section {{ $attributes->class('price-list') }} aria-labelledby="price-list">
        <h2 id="price-list">What a name costs</h2>
        <p class="quiet">You pay once. Numbers and hyphens count as letters.</p>
        <dl>
            @foreach ($list as $label => $price)
                <div><dt>{{ $label }}</dt><dd>{{ $price }}</dd></div>
            @endforeach
        </dl>
    </section>
@endif
