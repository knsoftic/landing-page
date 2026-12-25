@props(['route', 'options', 'current', 'counts', 'keep' => []])
<nav class="tabs" aria-label="Show">
    @foreach ($options as $key => $label)
        <a href="{{ route($route, array_filter(['show' => $key === 'all' ? null : $key] + $keep)) }}" @if ($key === $current) aria-current="page" @endif>{{ $label }} <span class="tabs__count">{{ $counts[$key] }}</span></a>
    @endforeach
</nav>
