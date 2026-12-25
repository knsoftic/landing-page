<?php

namespace App\Http\Controllers;

use App\Http\Requests\RegisterRequest;
use App\Models\Activity;
use App\Models\User;
use App\Support\SubdomainName;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class RegisterController extends Controller
{
    public function create(Request $request): View
    {
        // Remembers the name picked on the home page until the person can order it.
        if ($request->has('name')) {
            $name = SubdomainName::normalize($request->query('name'));
            $request->session()->put('wanted_name', SubdomainName::problem($name) ? null : $name);
        }

        return view('auth.register', ['wanted' => $request->session()->get('wanted_name')]);
    }

    public function store(RegisterRequest $request): RedirectResponse
    {
        try {
            $user = User::create($request->validated());
            Auth::login($user);
            Activity::record('register');
            defer(fn () => $user->sendEmailVerificationNotification());
        } catch (UniqueConstraintViolationException) {
            // The button was pressed twice and the first press made the account just now.
            if (! Auth::attempt($request->safe(['email', 'password']))) {
                throw ValidationException::withMessages(['email' => $request->messages()['email.unique']]);
            }
        }

        $request->session()->regenerate();

        return redirect()->route('verification.notice');
    }
}
