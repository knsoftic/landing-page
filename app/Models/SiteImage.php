<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class SiteImage extends Model
{
    protected $fillable = ['path', 'width', 'height'];

    protected static function booted(): void
    {
        static::deleted(fn (self $image) => Storage::disk('media')->delete([$image->path, self::small($image->path)]));
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /** The address in the page. It has no host, so it works on the subdomain and in the builder. */
    public function url(): string
    {
        return '/media/'.$this->path;
    }

    /** The smaller copy for phones. */
    public static function small(string $path): string
    {
        return str_replace('.webp', '-s.webp', $path);
    }
}
