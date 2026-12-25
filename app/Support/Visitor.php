<?php

namespace App\Support;

use DateTimeZone;
use Throwable;

/** What a browser tells about itself. Everything is worked out here, so no other company learns who visits a website. */
class Visitor
{
    /** Old names of time zones that some browsers still use. */
    private const OLD_ZONES = [
        'Africa/Asmera' => 'ER', 'America/Buenos_Aires' => 'AR', 'America/Catamarca' => 'AR', 'America/Coral_Harbour' => 'CA',
        'America/Cordoba' => 'AR', 'America/Coyhaique' => 'CL', 'America/Godthab' => 'GL', 'America/Indianapolis' => 'US',
        'America/Jujuy' => 'AR', 'America/Louisville' => 'US', 'America/Mendoza' => 'AR', 'Asia/Calcutta' => 'IN',
        'Asia/Katmandu' => 'NP', 'Asia/Rangoon' => 'MM', 'Asia/Saigon' => 'VN', 'Atlantic/Faeroe' => 'FO',
        'Europe/Kiev' => 'UA', 'Pacific/Enderbury' => 'KI', 'Pacific/Ponape' => 'FM', 'Pacific/Truk' => 'FM',
    ];

    public static function isRobot(string $agent): bool
    {
        return (bool) preg_match('/bot\b|bot\/|crawl|spider|slurp|headless|lighthouse|facebookexternalhit|facebot|whatsapp\/|curl|wget|python|okhttp|preview/i', $agent);
    }

    /** The country of the time zone that is set on the device. */
    public static function country(?string $zone): ?string
    {
        if (! $zone || isset(self::OLD_ZONES[$zone])) {
            return self::OLD_ZONES[$zone] ?? null;
        }
        try {
            $code = (new DateTimeZone($zone))->getLocation()['country_code'] ?? '??';
        } catch (Throwable) {
            return null;
        }

        return preg_match('/\A[A-Z]{2}\z/', $code) ? $code : null;
    }

    public static function countryName(?string $code): string
    {
        static $names;
        $names ??= require resource_path('countries.php');

        return $names[$code] ?? 'Unknown';
    }

    public static function device(string $agent): string
    {
        return match (true) {
            (bool) preg_match('/ipad|tablet|kindle|silk|android(?!.*mobile)/i', $agent) => 'Tablet',
            (bool) preg_match('/mobi|iphone|ipod|android/i', $agent) => 'Phone',
            default => 'Computer',
        };
    }

    public static function browser(string $agent): string
    {
        // The order matters: most browsers also call themselves Chrome and Safari.
        return self::first($agent, [
            'Instagram' => 'Instagram app', 'FBAN|FBAV|FB_IAB' => 'Facebook app', 'musical_ly|Bytedance|TikTok' => 'TikTok app', 'Snapchat' => 'Snapchat app',
            'Edg' => 'Edge', 'OPR\/|Opera' => 'Opera', 'SamsungBrowser' => 'Samsung Internet', 'Firefox|FxiOS' => 'Firefox',
            'Chrome|CriOS' => 'Chrome', 'Safari' => 'Safari',
        ]);
    }

    public static function system(string $agent): string
    {
        return self::first($agent, [
            'Windows' => 'Windows', 'iPhone|iPad|iPod' => 'iOS', 'Android' => 'Android', 'Mac OS X|Macintosh' => 'macOS', 'CrOS' => 'ChromeOS', 'Linux' => 'Linux',
        ]);
    }

    /** @param  array<string, string>  $patterns */
    private static function first(string $agent, array $patterns): string
    {
        foreach ($patterns as $pattern => $name) {
            if (preg_match("/{$pattern}/", $agent)) {
                return $name;
            }
        }

        return 'Other';
    }
}
