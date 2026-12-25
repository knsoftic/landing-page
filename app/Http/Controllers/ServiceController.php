<?php

namespace App\Http\Controllers;

use App\Enums\RequestStatus;
use App\Http\Requests\StoreSubdomainRequest;
use App\Models\Activity;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Notifications\AddressRequested;
use App\Support\NamePrice;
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
        SubdomainRequest::closeLate();

        return view('services.index', [
            'sites' => $request->user()->sites()->withCount(['orders as new_orders' => fn ($query) => $query->where('status', 'new')])->latest('id')->get(),
            'requests' => $request->user()->subdomainRequests()->with('payment')->whereNot('status', RequestStatus::Approved)
                // An order the person cancelled is gone, one that ended by itself says why.
                ->where(fn ($query) => $query->whereNot('status', RequestStatus::Cancelled)->orWhereNotNull('rejection_reason'))
                ->latest('id')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('services.create', [
            'pending' => $request->user()->subdomainRequests()->open()->first(),
            'name' => SubdomainName::normalize($request->query('name', $request->session()->get('wanted_name'))),
            'list' => NamePrice::list(),
        ]);
    }

    public function store(StoreSubdomainRequest $request): RedirectResponse
    {
        SubdomainRequest::closeLate();
        $settings = NamePrice::settings();
        $price = NamePrice::of($request->validated('subdomain'), $settings);
        $subdomainRequest = $request->user()->subdomainRequests()->make($request->validated())->forceFill([
            'price' => $price,
            'currency' => $settings['currency'],
            'status' => $price ? RequestStatus::Unpaid : RequestStatus::Pending,
            'pay_until' => $price ? now()->addDays(NamePrice::HOLD_DAYS) : null,
        ]);
        $subdomainRequest->save();
        Activity::record('name.ordered', detail: $subdomainRequest->address());
        $request->session()->forget('wanted_name');

        if ($price) {
            return redirect()->route('orders.show', $subdomainRequest);
        }

        defer(fn () => Notification::send(User::mailableAdmins()->get(), new AddressRequested($subdomainRequest)));

        return redirect()->route('services.index')->with('status', 'Request sent. We will email you the answer.');
    }
}
