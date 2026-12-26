<?php

use App\Builder\Document;
use App\Models\Site;
use Illuminate\Database\Migrations\Migration;

/** Gives the saved websites the field for a TikTok Pixel, so that nothing looks changed after the next save. */
return new class extends Migration
{
    public function up(): void
    {
        foreach (Site::whereNotNull('draft')->orWhereNotNull('published')->lazyById() as $site) {
            foreach (['draft', 'published'] as $part) {
                if ($site->$part !== null) {
                    $site->$part = Document::clean($site->$part, $site->id);
                }
            }
            $site->timestamps = false;
            $site->save();
        }
    }
};
