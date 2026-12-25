<?php

namespace App\Builder;

class Link
{
    /** Returns a safe link, or an empty string. Emails, phone numbers and "example.com" get what they need in front. */
    public static function clean(string $value): string
    {
        $value = trim($value);

        if ($value === '' || strlen($value) > 500 || preg_match('/[\x00-\x1F\x7F"<>\\\\]/', $value)) {
            return '';
        }

        if (preg_match('~\A(#[\w-]+|/(?!/)[\w\-/]*(\?[\w\-=&]+)?(#[\w-]+)?)\z~', $value)) {
            return $value;
        }

        if (preg_match('/\A\+?[0-9][0-9 ()\-]{6,}\z/', $value)) {
            return 'tel:'.preg_replace('/[^0-9+]/', '', $value);
        }

        if (filter_var($value, FILTER_VALIDATE_EMAIL)) {
            return 'mailto:'.$value;
        }

        if (preg_match('/\A(mailto|tel):[^\s]+\z/i', $value)) {
            return $value;
        }

        if (! preg_match('~\Ahttps?://~i', $value)) {
            if (! preg_match('~\A[a-z0-9-]+(\.[a-z0-9-]+)+([/?#:]|\z)~i', $value)) {
                return '';
            }
            $value = 'https://'.$value;
        }

        return filter_var($value, FILTER_VALIDATE_URL) ? $value : '';
    }
}
