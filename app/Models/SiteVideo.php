<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** A video a person uploaded. Its name ends with its size, for example abc-1280x720.mp4, and its first picture has the same name. */
class SiteVideo extends Model
{
    protected $fillable = ['path', 'bytes'];

    protected static function booted(): void
    {
        static::deleted(fn (self $video) => Storage::disk('media')->delete([$video->path, self::poster($video->path)]));
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function url(): string
    {
        return '/media/'.$this->path;
    }

    public static function poster(string $path): string
    {
        return preg_replace('/\.(mp4|webm)\z/', '.webp', $path);
    }

    /** @return array{0: int, 1: int} Width and height, as written in the name */
    public static function size(string $path): array
    {
        return preg_match('/-(\d+)x(\d+)\.(?:mp4|webm)\z/', $path, $match) ? [max(1, (int) $match[1]), max(1, (int) $match[2])] : [16, 9];
    }
}
