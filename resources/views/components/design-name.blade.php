@props(['site'])
@if (! $site->template)<span class="quiet">{{ $site->begun ?? $site->draft !== null ? 'Not known, chosen before we kept a log' : 'None yet' }}</span>
@else{{ $site->templateName() }}<span class="quiet sub">@if ($site->template_at)<x-when :time="$site->template_at" />@else probably, chosen before we kept a log @endif</span>@endif
