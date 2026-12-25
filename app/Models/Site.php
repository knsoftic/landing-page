<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $fillable = ['user_id', 'subdomain'];

    protected $attributes = ['draft_version' => 0];

    protected function casts(): array
    {
        return [
            'draft' => 'array',
            'published' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(SiteImage::class);
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft !== null && $this->draft != $this->published;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): string
    {
        return $this->subdomain.'.'.config('sites.root_domain');
    }

    /** The full link, with the scheme and port the main site uses. */
    public function url(): string
    {
        $main = parse_url(config('app.url'));

        return ($main['scheme'] ?? 'https').'://'.$this->address().(isset($main['port']) ? ':'.$main['port'] : '');
    }
}
