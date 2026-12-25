<x-layout title="Choose a design" panel>
    <div class="page-head"><h1>Choose a design</h1></div>
    <p class="lead">This is only the start for <strong class="address">{{ $site->address() }}</strong>. You can change every text, picture and color afterwards.</p>
    <ul class="designs">
        @foreach ($templates as $key => $template)
            <li class="card design">
                <div class="design__shot"><iframe src="{{ route('builder.template', [$site, $key]) }}" title="Design {{ $template['label'] }}" tabindex="-1" aria-hidden="true"></iframe></div>
                <h2>{{ $template['label'] }}</h2>
                <p>{{ $template['about'] }}</p>
                <form method="post" action="{{ route('builder.start', $site) }}">
                    @csrf
                    <input type="hidden" name="template" value="{{ $key }}">
                    <button class="button" type="submit" aria-label="Start with {{ $template['label'] }}">Start with this</button>
                </form>
            </li>
        @endforeach
    </ul>
</x-layout>
