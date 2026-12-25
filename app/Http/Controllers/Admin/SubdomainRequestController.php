<?php

namespace App\Http\Controllers\Admin;

use App\Actions\ReviewSubdomainRequest;
use App\Enums\RequestStatus;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Payment;
use App\Models\SubdomainRequest;
use App\Notifications\AddressReviewed;
use App\Notifications\PaymentNotFound;
use App\Support\Money;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

use function Illuminate\Support\defer;

class SubdomainRequestController extends Controller
{
    public function index(Request $request): View
    {
        SubdomainRequest::closeLate();
        $status = RequestStatus::tryFrom((string) $request->query('status')) ?? RequestStatus::Pending;
        $search = trim((string) $request->query('q'));

        $requests = SubdomainRequest::query()
            ->with(['user', 'reviewer', 'payments' => fn ($query) => $query->latest('id')])
            ->where('status', $status)
            ->when($search !== '', function (Builder $query) use ($search) {
                $query->where(fn (Builder $query) => Search::in($query, ['subdomain'], $search)
                    ->orWhereHas('user', fn (Builder $user) => Search::in($user, ['name', 'email'], $search))
                    ->orWhereHas('payments', fn (Builder $payment) => Search::in($payment, ['reference'], $search)));
            })
            // The oldest request waits longest, so it comes first; reviewed ones show the newest first.
            ->when(in_array($status, [RequestStatus::Pending, RequestStatus::Unpaid], true),
                fn (Builder $query) => $query->oldest('id'),
                fn (Builder $query) => $query->latest('reviewed_at')->latest('id'))
            ->paginate(20)
            ->withQueryString();

        return view('admin.requests', [
            'requests' => $requests,
            'current' => $status,
            'search' => $search,
            'income' => $status === RequestStatus::Approved
                ? Payment::where('status', 'accepted')->toBase()->selectRaw('currency, sum(amount) as total')->groupBy('currency')->get()->map(fn ($row) => Money::format((int) $row->total, $row->currency))->all()
                : [],
            'counts' => SubdomainRequest::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function approve(Request $request, SubdomainRequest $subdomainRequest, ReviewSubdomainRequest $review): RedirectResponse
    {
        $site = $review->approve($subdomainRequest, $request->user());
        Activity::record('name.approved', $subdomainRequest->user, $site, $site->address());
        defer(fn () => $subdomainRequest->user->notify(new AddressReviewed($subdomainRequest)));

        return back()->with('status', "Approved. {$site->address()} now belongs to {$subdomainRequest->user->name}.");
    }

    /** The payment is not there. The customer gets another try. */
    public function askAgain(Request $request, SubdomainRequest $subdomainRequest, ReviewSubdomainRequest $review): RedirectResponse
    {
        $note = $request->validate(['note' => ['nullable', 'string', 'max:500']])['note'] ?? null;

        $review->askAgain($subdomainRequest, $request->user(), $note);
        Activity::record('name.unpaid', $subdomainRequest->user, detail: $subdomainRequest->address());
        defer(fn () => $subdomainRequest->user->notify(new PaymentNotFound($subdomainRequest, $note)));

        return back()->with('status', "We asked {$subdomainRequest->user->name} to check the payment for {$subdomainRequest->address()}.");
    }

    public function receipt(Payment $payment): StreamedResponse
    {
        abort_unless($payment->receipt && Storage::disk('local')->exists($payment->receipt), 404);

        return Storage::disk('local')->response($payment->receipt, headers: ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function reject(Request $request, SubdomainRequest $subdomainRequest, ReviewSubdomainRequest $review): RedirectResponse
    {
        $data = $request->validate(['reason' => ['nullable', 'string', 'max:500']]);

        $review->reject($subdomainRequest, $request->user(), $data['reason'] ?? null);
        Activity::record('name.rejected', $subdomainRequest->user, detail: $subdomainRequest->address());
        defer(fn () => $subdomainRequest->user->notify(new AddressReviewed($subdomainRequest)));

        return back()->with('status', "Rejected the request for {$subdomainRequest->address()}.");
    }
}
