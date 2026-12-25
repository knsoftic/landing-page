<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', ['users' => User::withCount('sites')->latest('id')->paginate(30)]);
    }

    public function confirm(User $user): RedirectResponse
    {
        // An admin's email must be confirmed from the inbox, because password reset links go there.
        abort_if($user->is_admin, 403);
        $user->markEmailAsVerified();

        return back()->with('status', "{$user->email} is confirmed.");
    }
}
