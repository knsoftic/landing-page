<?php

namespace App\Http\Controllers;

use App\Models\SubdomainRequest;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        SubdomainRequest::closeLate();

        return view('dashboard', [
            'user' => $request->user(),
            'sites' => $request->user()->sites()->latest('id')->get(),
            'pending' => $request->user()->subdomainRequests()->open()->get(),
        ]);
    }
}
