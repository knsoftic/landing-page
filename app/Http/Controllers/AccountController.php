<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class AccountController extends Controller
{
    public function edit(Request $request): View
    {
        return view('account', ['user' => $request->user()]);
    }

    public function updateEmail(Request $request): RedirectResponse
    {
        $user = $request->user();
        $request->merge(['email' => Str::lower(trim((string) $request->string('email')))]);
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'your_password' => ['required', 'string', 'current_password'],
        ], [
            'email.required' => 'Enter your email address.',
            'email.email' => 'Enter a complete email address, for example name@example.com.',
            'email.unique' => 'Another account already uses this email.',
            'your_password.required' => 'Enter your password.',
            'your_password.current_password' => 'This is not your current password.',
        ]);

        if ($data['email'] === $user->email) {
            return back()->with('status', 'This is already your email.');
        }

        $old = $user->email;
        $user->forceFill(['email' => $data['email'], 'email_verified_at' => null])->save();
        Activity::record('email.changed', detail: "{$old} → {$user->email}");
        defer(fn () => $user->sendEmailVerificationNotification());

        return back()->with('status', "Email changed. Open the link we sent to {$user->email} to confirm it.");
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'max:72', 'confirmed'],
        ], [
            'current_password.required' => 'Enter your current password.',
            'current_password.current_password' => 'This is not your current password.',
            'password.required' => 'Choose a new password.',
            'password.min' => 'Use at least 8 characters.',
            'password.confirmed' => 'The two new passwords are not the same.',
        ]);

        // Other devices are logged out too, because their session holds the old password hash.
        $request->user()->update(['password' => $data['password']]);
        Activity::record('password.changed');

        return back()->with('status', 'Password changed. Your other devices are logged out.');
    }
}
