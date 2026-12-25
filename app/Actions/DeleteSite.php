<?php

namespace App\Actions;

use App\Models\Site;
use Illuminate\Support\Facades\Storage;

/** Removes a website with everything that belongs to it: pages, store, orders, visits, pictures and videos. */
class DeleteSite
{
    public function __invoke(Site $site): void
    {
        $id = $site->id;
        $site->delete();
        Storage::disk('media')->deleteDirectory((string) $id);
    }
}
