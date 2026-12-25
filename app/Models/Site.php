<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Site extends Model
{
    protected $fillable = ['user_id', 'subdomain', 'store'];

    /** A new store. "delivery" and "free_from" are amounts, "transfer" is the text with the bank account. */
    public const STORE = ['open' => true, 'currency' => 'PKR', 'delivery' => 0, 'free_from' => null, 'cod' => true, 'transfer' => '', 'whatsapp' => '', 'notify' => true, 'note' => ''];

    protected $attributes = ['draft_version' => 0];

    protected function casts(): array
    {
        return [
            'draft' => 'array',
            'published' => 'array',
            'store' => 'array',
            'published_at' => 'datetime',
        ];
    }

    public function images(): HasMany
    {
        return $this->hasMany(SiteImage::class);
    }

    public function videos(): HasMany
    {
        return $this->hasMany(SiteVideo::class);
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function categories(): HasMany
    {
        return $this->hasMany(ProductCategory::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function discounts(): HasMany
    {
        return $this->hasMany(Discount::class);
    }

    /** @return array{open: bool, currency: string, delivery: int, free_from: ?int, cod: bool, transfer: string, whatsapp: string, notify: bool, note: string} */
    public function storeSettings(): array
    {
        return ($this->store ?? []) + self::STORE;
    }

    /** The settings of the shop, or null when visitors cannot buy anything. */
    public function shop(): ?array
    {
        return $this->store && $this->storeSettings()['open'] ? $this->storeSettings() : null;
    }

    /** @return array<string, string> The ways to pay that are switched on */
    public function payments(): array
    {
        $settings = $this->storeSettings();

        return array_intersect_key(Order::PAYMENTS, array_filter(['cod' => $settings['cod'], 'transfer' => $settings['transfer'] !== '']));
    }

    public function events(): HasMany
    {
        return $this->hasMany(SiteEvent::class);
    }

    public function hasUnpublishedChanges(): bool
    {
        return $this->draft !== null && $this->draft != $this->published;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function address(): string
    {
        return $this->subdomain.'.'.config('sites.root_domain');
    }

    /** The full link, with the scheme and port the main site uses. */
    public function url(): string
    {
        $main = parse_url(config('app.url'));

        return ($main['scheme'] ?? 'https').'://'.$this->address().(isset($main['port']) ? ':'.$main['port'] : '');
    }
}
