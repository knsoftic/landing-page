@php $items = array_filter($b['items'], fn ($item) => $item['src']); @endphp
@if ($items)
    <div class="gal gal--{{ $b['columns'] }}">
        @foreach ($items as $item)
            <img @class(['ratio-'.$b['ratio'] => $b['ratio']]) src="{{ App\Models\SiteImage::small($item['src']) }}" srcset="{{ $r->srcset($item['src']) }}" sizes="(min-width: 768px) 33vw, 50vw" alt="{{ $item['alt'] }}" loading="lazy">
        @endforeach
    </div>
@elseif ($r->editing)
    <div class="edit-empty ratio-16-9">Add pictures to the gallery</div>
@endif
