<?php

namespace App\Support;

use App\Models\Setting;

/** What a name costs. Short names are rare, so they cost more. An admin sets the prices and the accounts to pay to. */
class NamePrice
{
    /** The shortest name of every step => the price in the form until an admin saves other ones. */
    public const STEPS = [3 => 1000000, 4 => 600000, 5 => 400000, 6 => 250000, 8 => 150000, 10 => 80000, 13 => 0];

    public const MAX_METHODS = 6;

    /** Days a name stays reserved while the payment is missing. */
    public const HOLD_DAYS = 2;

    /** @return array{on: bool, currency: string, steps: array<int, int>, methods: list<array{name: string, holder: string, number: string, note: string}>} */
    public static function settings(): array
    {
        return Setting::read('prices') + ['on' => false, 'currency' => 'PKR', 'steps' => self::STEPS, 'methods' => []];
    }

    /** The price in the smallest unit, 0 when the name costs nothing. */
    public static function of(string $name, ?array $settings = null): int
    {
        $settings ??= self::settings();
        if (! $settings['on']) {
            return 0;
        }

        $price = 0;
        foreach (array_keys(self::STEPS) as $from) {
            if (strlen($name) >= $from) {
                $price = (int) ($settings['steps'][$from] ?? 0);
            }
        }

        return $price;
    }

    /** For a sentence or a button, or null while names are not sold. */
    public static function text(string $name, ?array $settings = null): ?string
    {
        $settings ??= self::settings();
        if (! $settings['on']) {
            return null;
        }
        $price = self::of($name, $settings);

        return $price ? Money::format($price, $settings['currency']) : 'No cost';
    }

    /** @return array<int, string> The shortest name of every step => "6 to 7 letters" */
    public static function labels(): array
    {
        $starts = array_keys(self::STEPS);
        $labels = [];
        foreach ($starts as $index => $from) {
            $to = isset($starts[$index + 1]) ? $starts[$index + 1] - 1 : null;
            $labels[$from] = $to === null ? "{$from} letters and more" : ($to === $from ? "{$from} letters" : "{$from} to {$to} letters");
        }

        return $labels;
    }

    /** @return array<string, string> The price list for visitors, empty while names are not sold */
    public static function list(): array
    {
        $settings = self::settings();
        if (! $settings['on']) {
            return [];
        }

        $list = [];
        foreach (self::labels() as $from => $label) {
            $price = (int) ($settings['steps'][$from] ?? 0);
            $list[$label] = $price ? Money::format($price, $settings['currency']) : 'No cost';
        }

        return $list;
    }
}
