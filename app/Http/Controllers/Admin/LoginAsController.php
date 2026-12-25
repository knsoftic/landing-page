<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** An admin uses the panel exactly as a customer sees it, and goes back with one press. */
class LoginAsController extends Controller
{
    private const PLACES = ['builder' => 'builder.show', 'analytics' => 'analytics', 'store' => 'store.show'];

    public function store(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is_admin || $user->disabled_at, 403);
        $data = $request->validate([
            'site' => ['nullable', 'integer', Rule::exists('sites', 'id')->where('user_id', $user->id)],
            'open' => ['nullable', Rule::in(array_keys(self::PLACES))],
        ]);

        $admin = $request->user();
        Activity::record('admin.login_as', $user);

        // Nothing of the admin's own visit may stay behind in the session.
        $request->session()->invalidate();
        Auth::login($user);
        $request->session()->put('admin_id', $admin->id);
        $request->session()->regenerateToken();

        return isset($data['site'], $data['open'])
            ? redirect()->route(self::PLACES[$data['open']], $data['site'])
            : redirect()->route('dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $admin = User::where('is_admin', true)->whereNull('disabled_at')->find($request->session()->get('admin_id'));
        abort_unless((bool) $admin, 403);
        $user = $request->user();

        $request->session()->invalidate();
        Auth::login($admin);
        $request->session()->regenerateToken();

        return redirect()->route('admin.users.show', $user);
    }
}
