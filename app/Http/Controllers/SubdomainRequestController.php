<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSubdomainRequest;
use App\Models\User;
use App\Support\SubdomainName;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SubdomainRequestController extends Controller
{
    public function create(Request $request): View
    {
        return view('home', [
            'pending' => $request->user()?->subdomainRequests()->pending()->first(),
        ]);
    }

    public function store(StoreSubdomainRequest $request): RedirectResponse
    {
        $user = DB::transaction(function () use ($request) {
            $user = $request->user() ?? User::create($request->safe(['name', 'email', 'phone', 'password']));
            $user->subdomainRequests()->create($request->safe(['subdomain', 'purpose']));

            return $user;
        });

        if (! $request->user()) {
            Auth::login($user);
            $request->session()->regenerate();
        }

        return redirect()->route('dashboard')->with('status', 'Request sent. You will see the answer on this page.');
    }

    public function availability(Request $request): JsonResponse
    {
        $name = SubdomainName::normalize($request->string('name'));
        $problem = SubdomainName::problem($name);

        return response()->json([
            'available' => $problem === null,
            'message' => $problem ?? $name.'.'.config('sites.root_domain').' is free.',
        ]);
    }
}
