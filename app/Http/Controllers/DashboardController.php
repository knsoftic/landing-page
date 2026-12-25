<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $requests = $request->user()->subdomainRequests()->latest('id')->get();

        return view('dashboard', [
            'sites' => $request->user()->sites()->latest('id')->get(),
            'requests' => $requests,
            'hasPending' => $requests->contains('status', RequestStatus::Pending),
        ]);
    }
}
