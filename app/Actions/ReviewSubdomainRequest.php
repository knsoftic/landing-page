<?php

namespace App\Actions;

use App\Enums\RequestStatus;
use App\Models\Site;
use App\Models\SubdomainRequest;
use App\Models\User;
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

            return $site;
        });
    }

    public function reject(SubdomainRequest $request, User $admin, ?string $reason): void
    {
        $this->close($request, $admin, RequestStatus::Rejected, $reason);
    }

    /** Only a pending request can be closed, so two admins cannot review the same one twice. */
    private function close(SubdomainRequest $request, User $admin, RequestStatus $status, ?string $reason = null): void
    {
        $closed = SubdomainRequest::pending()->whereKey($request->getKey())->update([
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
