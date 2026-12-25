<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class PasswordResetController extends Controller
{
    public function create(): View
    {
        return view('auth.forgot-password');
    }

    public function store(Request $request): RedirectResponse
    {
        $email = Str::lower($request->validate(['email' => ['required', 'string', 'email']])['email']);

        // Same answer and same speed for every email, so nobody can find out who has an account.
        defer(fn () => Password::sendResetLink(['email' => $email]));

        return back()->with('status', "If {$email} has an account, a link to choose a new password is on its way.");
    }

    public function edit(Request $request, string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => (string) $request->query('email')]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string', PasswordRule::min(8), 'max:72', 'confirmed'],
        ], [
            'password.required' => 'Choose a new password.',
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The two new passwords are not the same.',
        ]);
        $data['email'] = Str::lower($data['email']);

        $result = Password::reset($data, function (User $user, string $password) {
            $user->forceFill(['password' => $password, 'remember_token' => Str::random(60)])->save();
            Activity::record('password.reset', $user);
        });

        if ($result !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'This link is too old or was already used. Ask for a new one.',
            ]);
        }

        return redirect()->route('login')->with('status', 'Password changed. Log in with the new one.');
    }
}
