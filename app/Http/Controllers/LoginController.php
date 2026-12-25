<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Admin\LoginAsController;
use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);

        $closed = false;
        $open = function (User $user) use (&$closed) {
            return ! $closed = $user->disabled_at !== null;
        };
        if (! Auth::attemptWhen($credentials, $open, $request->boolean('remember'))) {
            if ($user = User::firstWhere('email', $credentials['email'])) {
                Activity::record($closed ? 'login.refused' : 'login.failed', $user, together: true);
            }
            throw ValidationException::withMessages([
                'email' => $closed ? User::CLOSED : 'The email or password is not correct.',
            ]);
        }

        $request->session()->regenerate();

        Activity::record('login');

        return redirect()->intended(route($request->user()->is_admin ? 'admin.overview' : 'dashboard'));
    }

    public function destroy(Request $request, LoginAsController $loginAs): RedirectResponse
    {
        // An admin who looks at somebody's account goes back to the own one.
        if ($request->session()->has('admin_id')) {
            return $loginAs->destroy($request);
        }

        Activity::record('logout');
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home');
    }
}
