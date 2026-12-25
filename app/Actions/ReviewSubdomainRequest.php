<?php

namespace App\Actions;

use App\Enums\RequestStatus;
use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Support\NamePrice;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ReviewSubdomainRequest
{
    /** Gives the subdomain to the person who asked for it. */
    public function approve(SubdomainRequest $request, User $admin): Site
    {
        return DB::transaction(function () use ($request, $admin) {
            $this->close($request, $admin, RequestStatus::Approved);

            if (Site::where('subdomain', $request->subdomain)->exists()) {
                throw ValidationException::withMessages([
                    'review' => "{$request->address()} already belongs to someone else. Reject this request instead.",
                ]);
            }

            $site = Site::create([
                'user_id' => $request->user_id,
                'subdomain' => $request->subdomain,
            ]);

            $request->site()->associate($site)->save();
            $this->closePayment($request, $admin, 'accepted');

            return $site;
        });
    }

    public function reject(SubdomainRequest $request, User $admin, ?string $reason): void
    {
        DB::transaction(function () use ($request, $admin, $reason) {
            $this->close($request, $admin, RequestStatus::Rejected, $reason);
            $this->closePayment($request, $admin, 'refused', $reason);
        });
    }

    /** The money is not there: the order stays, and the customer can send the payment details again. */
    public function askAgain(SubdomainRequest $request, User $admin, ?string $note): void
    {
        DB::transaction(function () use ($request, $admin, $note) {
            $back = SubdomainRequest::pending()->whereKey($request->getKey())->where('price', '>', 0)->update([
                'status' => RequestStatus::Unpaid,
                'pay_until' => now()->addDays(NamePrice::HOLD_DAYS),
            ]);
            if (! $back) {
                throw ValidationException::withMessages(['review' => "The request for {$request->address()} was already reviewed."]);
            }
            $this->closePayment($request, $admin, 'refused', $note);
            $request->refresh();
        });
    }

    private function closePayment(SubdomainRequest $request, User $admin, string $status, ?string $note = null): void
    {
        $request->payments()->where('status', 'waiting')->update([
            'status' => $status,
            'note' => $note,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
        ]);
    }

    /** Only an open request can be closed, so two admins cannot review the same one twice. */
    private function close(SubdomainRequest $request, User $admin, RequestStatus $status, ?string $reason = null): void
    {
        $closed = SubdomainRequest::whereIn('status', [RequestStatus::Pending, RequestStatus::Unpaid])->whereKey($request->getKey())->update([
            'status' => $status,
            'rejection_reason' => $reason,
            'reviewed_by' => $admin->getKey(),
            'reviewed_at' => now(),
        ]);

        if (! $closed) {
            throw ValidationException::withMessages([
                'review' => "The request for {$request->address()} was already reviewed.",
            ]);
        }

        $request->refresh();
    }
}
