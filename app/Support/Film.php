<?php

namespace App\Support;

/** Looks into an uploaded video, without a video program on the server. */
class Film
{
    private const MAX_INDEX = 16 * 1024 * 1024;

    /** True for the format iPhones record in. Most other phones and computers cannot play it. */
    public static function isHevc(string $file): bool
    {
        $index = self::index($file);

        return $index !== null && (str_contains($index, 'hvc1') || str_contains($index, 'hev1'));
    }

    /** The part of an MP4 file that describes its tracks. Null when there is none, for example in WebM. */
    private static function index(string $file): ?string
    {
        $handle = fopen($file, 'rb');
        $end = filesize($file);
        $at = 0;
        $found = null;

        while ($at + 8 <= $end && fseek($handle, $at) === 0) {
            ['size' => $size, 'type' => $type] = unpack('Nsize/a4type', fread($handle, 8));
            $head = 8;
            if ($size === 1) {
                $size = unpack('J', str_pad((string) fread($handle, 8), 8, "\0"))[1];
                $head = 16;
            } elseif ($size === 0) {
                $size = $end - $at;
            }
            if ($size < $head) {
                break;
            }
            if ($type === 'moov') {
                $found = (string) fread($handle, max(1, min($size - $head, self::MAX_INDEX)));
                break;
            }
            $at += $size;
        }
        fclose($handle);

        return $found;
    }
}
