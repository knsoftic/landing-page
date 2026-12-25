<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Product extends Model
{
    public const MAX_IMAGES = 8;

    public const MAX_OPTIONS = 3;

    protected $guarded = ['id'];

    protected $attributes = ['images' => '[]', 'options' => '[]', 'is_active' => true];

    protected function casts(): array
    {
        return ['images' => 'array', 'options' => 'array', 'is_active' => 'boolean', 'is_sample' => 'boolean', 'price' => 'integer', 'old_price' => 'integer', 'stock' => 'integer'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'product_category_id');
    }

    public function scopeVisible(Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function isSoldOut(): bool
    {
        return $this->stock === 0;
    }

    public function image(): string
    {
        return $this->images[0] ?? '';
    }

    public function priceText(string $currency): string
    {
        return Money::format($this->price, $currency);
    }

    /** How much cheaper it is than before, in percent. */
    public function percentOff(): int
    {
        return $this->old_price > $this->price ? (int) floor(($this->old_price - $this->price) / $this->old_price * 100) : 0;
    }

    /** The part of the address for this name that no other product of the website uses. */
    public static function freeSlug(Site $site, string $name, ?int $except = null): string
    {
        $slug = $base = Str::limit(Str::slug($name), 120, '') ?: 'product';
        for ($number = 2; $site->products()->where('slug', $slug)->when($except, fn ($query) => $query->whereKeyNot($except))->exists(); $number++) {
            $slug = "{$base}-{$number}";
        }

        return $slug;
    }
}
