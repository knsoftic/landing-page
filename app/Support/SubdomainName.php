<?php

namespace App\Support;

use App\Models\Site;
use App\Models\SubdomainRequest;
use Illuminate\Support\Str;

class SubdomainName
{
    /** Lowercases the name and drops the root domain when someone types the full address. */
    public static function normalize(mixed $value): string
    {
        return (string) Str::of(is_array($value) ? '' : (string) $value)
            ->trim()
            ->lower()
            ->chopEnd('.'.config('sites.root_domain'));
    }

    /** Returns why a normalized name cannot be requested, or null when it is free. */
    public static function problem(string $name): ?string
    {
        $min = config('sites.min_length');
        $max = config('sites.max_length');

        if (strlen($name) < $min || strlen($name) > $max) {
            return "Use {$min} to {$max} characters.";
        }

        if (! preg_match('/\A[a-z0-9]+(?:-[a-z0-9]+)*\z/', $name)) {
            return 'Use only English letters, numbers and single hyphens, for example my-shop.';
        }

        if (in_array($name, config('sites.reserved'), true)) {
            return 'This name is reserved. Try another one.';
        }

        if (Site::where('subdomain', $name)->exists()
            || SubdomainRequest::pending()->where('subdomain', $name)->exists()) {
            return 'This name is already taken. Try another one.';
        }

        return null;
    }

    /**
     * Free names that look like the one that cannot be used.
     *
     * @return list<string>
     */
    public static function suggestions(string $name): array
    {
        $base = trim(substr(Str::slug($name), 0, config('sites.max_length') - 7), '-');

        if ($base === '') {
            return [];
        }

        return collect([$base, "{$base}-online", "my-{$base}", "{$base}-shop", "{$base}-web"])
            ->filter(fn (string $option) => $option !== $name && self::problem($option) === null)
            ->take(3)
            ->values()
            ->all();
    }
}
