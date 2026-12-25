<?php

namespace App\Actions;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Removes an account with its websites, orders, payments and receipts. */
class DeleteUser
{
    public function __invoke(User $user): void
    {
        $sites = $user->sites()->get(['id', 'user_id', 'subdomain']);
        $receipts = Payment::whereRelation('request', 'user_id', $user->id)->whereNotNull('receipt')->pluck('receipt')->all();

        DB::transaction(function () use ($user) {
            DB::table('sessions')->where('user_id', $user->id)->delete();
            DB::table('password_reset_tokens')->where('email', $user->email)->delete();
            $user->delete();
        });

        // The tables are clean now. Files go last, because they cannot be brought back.
        foreach ($sites as $site) {
            Storage::disk('media')->deleteDirectory((string) $site->id);
        }
        Storage::disk('local')->delete($receipts);
    }
}
