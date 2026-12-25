<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class EmailConfirmationController extends Controller
{
    public function show(Request $request): View|RedirectResponse
    {
        return $request->user()->hasVerifiedEmail()
            ? redirect()->route('dashboard')
            : view('auth.confirm-email', ['user' => $request->user()]);
    }

    public function send(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->hasVerifiedEmail()) {
            return redirect()->route('dashboard');
        }

        defer(fn () => $user->sendEmailVerificationNotification());

        return back()->with('status', "We sent a new link to {$user->email}.");
    }

    public function confirm(EmailVerificationRequest $request): RedirectResponse
    {
        if (! $request->user()->hasVerifiedEmail()) {
            $request->fulfill();
            Activity::record('email.confirmed');
        }

        return redirect()
            ->route($request->session()->get('wanted_name') ? 'services.create' : 'dashboard')
            ->with('status', 'Your email is confirmed. Welcome to your panel.');
    }
}
