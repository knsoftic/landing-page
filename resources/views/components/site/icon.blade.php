@props(['name', 'size' => 24, 'fill' => false])
<svg viewBox="0 0 24 24" width="{{ $size }}" height="{{ $size }}" fill="{{ $fill ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="{{ App\Builder\Icons::PATHS[$name] }}" /></svg>
