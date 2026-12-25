<x-layout title="Choose a design" panel>
    <div class="page-head"><h1>Choose a design</h1></div>
    <p class="lead">This is only the start for <strong class="address">{{ $site->address() }}</strong>. You can change every text, picture and color afterwards.</p>
    <nav class="jump" aria-label="Kinds of designs">
        @foreach ($groups as $group => $label)
            <a href="#{{ $group }}">{{ $label }}</a>
        @endforeach
    </nav>
    @foreach ($groups as $group => $label)
        <section id="{{ $group }}" class="design-group" aria-labelledby="{{ $group }}-title">
            <h2 id="{{ $group }}-title">{{ $label }}</h2>
            <ul class="designs">
                @foreach (array_filter($templates, fn ($template) => $template['group'] === $group) as $key => $template)
                    <li class="card design">
                        <img class="design__shot" src="/img/designs/{{ $key }}.webp?v={{ @filemtime(public_path("img/designs/{$key}.webp")) }}" width="600" height="440" alt="" loading="lazy">
                        <h3>{{ $template['label'] }}</h3>
                        <p>{{ $template['about'] }}</p>
                        <form method="post" action="{{ route('builder.start', $site) }}">
                            @csrf
                            <input type="hidden" name="template" value="{{ $key }}">
                            <button class="button" type="submit" aria-label="Start with {{ $template['label'] }}">Start with this</button>
                            <a class="button button--quiet" href="{{ route('builder.template', [$site, $key]) }}" target="_blank" aria-label="Look at {{ $template['label'] }}, opens in a new tab">Look at it</a>
                        </form>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach
</x-layout>
