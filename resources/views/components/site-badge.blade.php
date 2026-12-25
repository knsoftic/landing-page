@props(['site'])
@if ($site->isOffline())<span class="badge badge--rejected">Switched off</span>
@elseif ($site->published_at)<span class="badge badge--approved">Online</span>
@else<span class="badge badge--pending">Not published</span>@endif
