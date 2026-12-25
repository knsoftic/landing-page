<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreSubdomainRequest;
use App\Models\User;
use App\Notifications\AddressRequested;
use App\Support\SubdomainName;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Notification;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class ServiceController extends Controller
{
    public function index(Request $request): View
    {
        return view('services.index', [
            'sites' => $request->user()->sites()->withCount(['orders as new_orders' => fn ($query) => $query->where('status', 'new')])->latest('id')->get(),
            'requests' => $request->user()->subdomainRequests()->whereNot('status', RequestStatus::Approved)->latest('id')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('services.create', [
            'pending' => $request->user()->subdomainRequests()->pending()->first(),
            'name' => SubdomainName::normalize($request->query('name', $request->session()->get('wanted_name'))),
        ]);
    }

    public function store(StoreSubdomainRequest $request): RedirectResponse
    {
        $subdomainRequest = $request->user()->subdomainRequests()->create($request->validated());
        $request->session()->forget('wanted_name');

        defer(fn () => Notification::send(User::mailableAdmins()->get(), new AddressRequested($subdomainRequest)));

        return redirect()->route('services.index')->with('status', 'Request sent. We will email you the answer.');
    }
}
