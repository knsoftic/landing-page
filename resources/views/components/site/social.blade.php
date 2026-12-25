@props(['items', 'r', 'style' => ''])
<div class="social" style="{{ $style }}">
    @foreach ($items as $item)
        @if ($item['link'] !== '' || $r->editing)
            <a href="{{ $r->href($item['link']) }}" target="_blank" rel="noopener" aria-label="{{ App\Builder\Icons::SOCIAL[$item['network']] }}"><x-site.icon :name="$item['network']" /></a>
        @endif
    @endforeach
</div>
