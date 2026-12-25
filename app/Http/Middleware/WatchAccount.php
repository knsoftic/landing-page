<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Ends the visit of an account that is switched off, and notes when people were here last. */
class WatchAccount
{
    private const EVERY_MINUTES = 5;

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user) {
            return $next($request);
        }

        $adminId = $request->session()->get('admin_id');
        $allowed = $adminId ? User::whereKey($adminId)->where('is_admin', true)->exists() : true;
        if ($user->disabled_at || ! $allowed) {
            Auth::logoutCurrentDevice();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => User::CLOSED], 401)
                : redirect()->route('login')->withErrors(['email' => User::CLOSED]);
        }

        if (! $adminId && (! $user->last_seen_at || $user->last_seen_at->lt(now()->subMinutes(self::EVERY_MINUTES)))) {
            // Straight to the table, so that "updated" keeps its meaning.
            User::whereKey($user->id)->toBase()->update([
                'last_seen_at' => now(),
                'last_ip' => $request->ip(),
                'last_agent' => Str::limit((string) $request->userAgent(), 300, ''),
            ]);
        }

        return $next($request);
    }
}
