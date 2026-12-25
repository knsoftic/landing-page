<?php

namespace App\Support;

use App\Models\SiteImage;
use GdImage;
use Illuminate\Support\Facades\Storage;

/** Draws an uploaded picture again as WebP. Hidden data such as the place it was taken is lost on the way. */
class Picture
{
    private const LARGE = 1800;

    private const SMALL = 800;

    /** @return array{width: int, height: int}|null  Null when the file is not a readable picture */
    public static function store(string $file, string $path): ?array
    {
        $image = @imagecreatefromstring(file_get_contents($file));
        if (! $image) {
            return null;
        }

        imagepalettetotruecolor($image);
        $large = self::fit($image, self::LARGE);
        $disk = Storage::disk('media');
        $disk->put($path, self::webp($large));
        $disk->put(SiteImage::small($path), self::webp(self::fit($large, self::SMALL)));

        return ['width' => imagesx($large), 'height' => imagesy($large)];
    }

    /** The picture as WebP, or null when the file is not a readable picture. */
    public static function convert(string $file): ?string
    {
        $image = @imagecreatefromstring(file_get_contents($file));
        if (! $image) {
            return null;
        }
        imagepalettetotruecolor($image);

        return self::webp(self::fit($image, self::LARGE));
    }

    private static function fit(GdImage $image, int $max): GdImage
    {
        $width = imagesx($image);
        $height = imagesy($image);
        $scale = min(1, $max / max($width, $height));
        $copy = imagecreatetruecolor(max(1, (int) round($width * $scale)), max(1, (int) round($height * $scale)));

        imagealphablending($copy, false);
        imagesavealpha($copy, true);
        imagecopyresampled($copy, $image, 0, 0, 0, 0, imagesx($copy), imagesy($copy), $width, $height);

        return $copy;
    }

    private static function webp(GdImage $image): string
    {
        ob_start();
        imagewebp($image, null, 82);

        return ob_get_clean();
    }
}
