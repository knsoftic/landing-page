<?php

namespace App\Models;

use App\Support\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** One thing a visitor did on a built website: opened a page, pressed a button, ordered something. */
class SiteEvent extends Model
{
    public const KEEP_DAYS = 90;

    public const UPDATED_AT = null;

    protected $guarded = ['id'];

    /** @param  array{type: string, page: string, label?: ?string, target?: ?string, source?: ?string, zone?: ?string}  $event */
    public static function record(Site $site, Request $request, array $event): void
    {
        $agent = (string) $request->userAgent();
        if ($agent === '' || Visitor::isRobot($agent)) {
            return;
        }

        $short = fn (?string $text, int $length) => filled($text) ? Str::limit(Str::squish($text), $length, '') : null;
        self::create([
            'site_id' => $site->id,
            'type' => $event['type'],
            'page' => $short($event['page'], 120) ?? '/',
            'label' => $short($event['label'] ?? null, 120),
            'target' => $short($event['target'] ?? null, 300),
            'source' => $short($event['source'] ?? null, 100),
            // Tells people apart without a cookie on their device.
            'visitor' => substr(hash_hmac('sha256', "{$site->id}|{$request->ip()}|{$agent}", config('app.key')), 0, 16),
            'ip' => $request->ip(),
            'country' => Visitor::country($event['zone'] ?? null),
            'device' => Visitor::device($agent),
            'browser' => Visitor::browser($agent),
            'system' => Visitor::system($agent),
        ]);

        // Nothing on the server runs on a schedule for this, so every now and then a visit takes the old ones away.
        if (random_int(1, 200) === 1) {
            self::old()->delete();
        }
    }

    public static function old(): Builder
    {
        return self::where('created_at', '<', now()->subDays(self::KEEP_DAYS + 1));
    }

    public function countryName(): string
    {
        return Visitor::countryName($this->country);
    }

    public function what(): string
    {
        return match ($this->type) {
            'click' => 'Pressed “'.($this->label ?? 'a picture').'”',
            'cart' => 'Put “'.$this->label.'” in the cart',
            'order' => 'Ordered '.$this->label,
            default => 'Opened '.($this->page === '/' ? 'the first page' : $this->page),
        };
    }
}
