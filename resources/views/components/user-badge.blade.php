@props(['user'])
@if ($user->disabled_at)<span class="badge badge--rejected">Switched off</span>
@elseif ($user->is_admin)<span class="badge badge--active">Admin</span>
@elseif (! $user->hasVerifiedEmail())<span class="badge badge--pending">Email not confirmed</span>
@else<span class="badge badge--approved">Active</span>@endif
