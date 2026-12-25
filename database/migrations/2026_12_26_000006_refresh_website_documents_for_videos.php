<?php

use App\Builder\Document;
use App\Models\Site;
use Illuminate\Database\Migrations\Migration;

/** Gives the saved websites the fields that were added to the builder since they were saved (own videos, badges, shine and glow). */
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
