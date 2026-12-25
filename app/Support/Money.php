<?php

namespace App\Support;

/** Amounts are whole numbers in the smallest unit, so nothing gets lost while adding up. */
class Money
{
    /** Code => [sign, name] */
    public const CURRENCIES = [
        'PKR' => ['Rs', 'Pakistani rupee'], 'USD' => ['$', 'US dollar'], 'EUR' => ['€', 'Euro'], 'GBP' => ['£', 'British pound'],
        'AED' => ['AED', 'UAE dirham'], 'SAR' => ['SAR', 'Saudi riyal'], 'QAR' => ['QAR', 'Qatari riyal'], 'OMR' => ['OMR', 'Omani rial'],
        'INR' => ['₹', 'Indian rupee'], 'BDT' => ['৳', 'Bangladeshi taka'], 'AFN' => ['AFN', 'Afghan afghani'], 'TRY' => ['₺', 'Turkish lira'],
        'MYR' => ['RM', 'Malaysian ringgit'], 'CAD' => ['CA$', 'Canadian dollar'], 'AUD' => ['A$', 'Australian dollar'],
    ];

    public static function format(int $amount, string $currency): string
    {
        $sign = self::CURRENCIES[$currency][0] ?? $currency;

        return $sign.(strlen($sign) > 1 && ctype_alpha($sign) ? "\u{00A0}" : '').number_format($amount / 100, $amount % 100 ? 2 : 0);
    }

    /** For an input field: 150 or 149.50 */
    public static function plain(?int $amount): string
    {
        return $amount === null ? '' : number_format($amount / 100, $amount % 100 ? 2 : 0, '.', '');
    }

    public static function parse(mixed $typed): int
    {
        return (int) round((float) str_replace([',', ' '], '', (string) $typed) * 100);
    }
}
