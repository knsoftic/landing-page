<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewSubdomainRequest;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\SubdomainRequest;
use App\Notifications\AddressReviewed;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class SubdomainRequestController extends Controller
{
    public function index(Request $request): View
    {
        $status = RequestStatus::tryFrom((string) $request->query('status')) ?? RequestStatus::Pending;
        $search = trim((string) $request->query('q'));

        $requests = SubdomainRequest::query()
            ->with(['user', 'reviewer'])
            ->where('status', $status)
            ->when($search !== '', function (Builder $query) use ($search) {
                $like = '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search).'%';
                $query->where(fn (Builder $query) => $query
                    ->whereRaw("subdomain like ? escape '!'", [$like])
                    ->orWhereHas('user', fn (Builder $user) => $user
                        ->whereRaw("(name like ? escape '!' or email like ? escape '!')", [$like, $like])));
            })
            // The oldest request waits longest, so it comes first; reviewed ones show the newest first.
            ->when($status === RequestStatus::Pending,
                fn (Builder $query) => $query->oldest('id'),
                fn (Builder $query) => $query->latest('reviewed_at')->latest('id'))
            ->paginate(20)
            ->withQueryString();

        return view('admin.requests', [
            'requests' => $requests,
            'current' => $status,
            'search' => $search,
            'counts' => SubdomainRequest::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function approve(Request $request, SubdomainRequest $subdomainRequest, ReviewSubdomainRequest $review): RedirectResponse
    {
        $site = $review->approve($subdomainRequest, $request->user());
        defer(fn () => $subdomainRequest->user->notify(new AddressReviewed($subdomainRequest)));

        return back()->with('status', "Approved. {$site->address()} now belongs to {$subdomainRequest->user->name}.");
    }

    public function reject(Request $request, SubdomainRequest $subdomainRequest, ReviewSubdomainRequest $review): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $review->reject($subdomainRequest, $request->user(), $data['reason'] ?? null);
        defer(fn () => $subdomainRequest->user->notify(new AddressReviewed($subdomainRequest)));

        return back()->with('status', "Rejected the request for {$subdomainRequest->address()}.");
    }
}
