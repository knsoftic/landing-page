<x-admin-layout title="Templates">
    <div class="page-head"><h1>Templates</h1><a href="{{ route('admin.activity', ['kind' => 'design']) }}">Every choice in the log</a></div>
    <section class="card wide" id="choices" aria-labelledby="choices-title">
        <h2 id="choices-title">Who uses which design</h2>
        @if ($choices->isEmpty())
            <p class="quiet">Nobody has chosen a design yet.</p>
        @else
            <div class="table-box"><table class="rows table--middle">
                <thead><tr><th scope="col">Person</th><th scope="col">Design</th><th scope="col">Chosen</th><th scope="col">Website</th><th scope="col">Status</th><th scope="col">From</th></tr></thead>
                <tbody>
                    @foreach ($choices as $site)
                        @php($choice = $site->template_at ? $site->activities->first() : null)
                        <tr>
                            <th scope="row"><span class="person"><x-avatar :name="$site->user->name" /><span class="people__text"><a href="{{ route('admin.users.show', $site->user) }}">{{ $site->user->name }}</a><span class="quiet sub">{{ $site->user->email }}</span></span></span></th>
                            <td data-label="Design"><span class="design-cell"><img src="/img/designs/{{ $site->template }}.webp" alt="" width="64" height="47" loading="lazy">{{ $site->templateName() }}@unless ($site->template_at) <span class="mini">Probably</span>@endunless</span></td>
                            <td data-label="Chosen" class="when"><x-when :time="$site->template_at" none="Before we kept a log" /></td>
                            <td data-label="Website"><a class="address" href="{{ route('admin.websites.show', $site) }}">{{ $site->subdomain }}</a></td>
                            <td data-label="Status"><x-site-badge :site="$site" /></td>
                            <td data-label="From">@if ($choice)<span class="when">{{ $choice->ip }}</span><span class="quiet sub">{{ $choice->from() }}</span>@else<span class="quiet">Not recorded then</span>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
            <x-pager :items="$choices" />
        @endif
    </section>

    <h2 class="between">All {{ $templates->count() }} designs, most used first</h2>
    <ul class="design-grid">
        @foreach ($templates as $key => $template)
            <li class="card design-tile">
                <img src="/img/designs/{{ $key }}.webp" alt="" width="600" height="440" loading="lazy">
                <h3>{{ $template['label'] }}</h3>
                <p class="quiet">{{ App\Builder\Templates::GROUPS[$template['group']] }}</p>
                @if ($template['sites'])
                    <p><a href="{{ route('admin.websites.index', ['template' => $key]) }}">{{ $template['sites'] }} {{ Str::plural('website', $template['sites']) }}</a>, {{ $template['published'] }} published</p>
                @else
                    <p class="quiet">Not used yet</p>
                @endif
            </li>
        @endforeach
    </ul>
</x-admin-layout>
