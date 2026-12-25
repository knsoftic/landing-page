<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Order extends Model
{
    /** Status => [text, look of the badge] */
    public const STATUSES = [
        'new' => ['New', 'pending'],
        'confirmed' => ['Confirmed', 'active'],
        'sent' => ['Sent', 'active'],
        'delivered' => ['Delivered', 'approved'],
        'cancelled' => ['Cancelled', 'rejected'],
    ];

    public const PAYMENTS = ['cod' => 'Cash on delivery', 'transfer' => 'Bank transfer'];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['paid_at' => 'datetime', 'subtotal' => 'integer', 'discount' => 'integer', 'delivery' => 'integer', 'total' => 'integer'];
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Orders that count as sales. */
    public function scopeCounted(Builder $query): void
    {
        $query->where('status', '!=', 'cancelled');
    }

    /** The phone number the way WhatsApp wants it, or null when the country is unknown. */
    public function chatNumber(): ?string
    {
        $digits = preg_replace('/\D/', '', $this->phone);

        return match (true) {
            str_starts_with($this->phone, '+') => $digits,
            str_starts_with($digits, '00') => substr($digits, 2),
            str_starts_with($digits, '0') && $this->currency === 'PKR' => '92'.substr($digits, 1),
            default => null,
        };
    }

    public function money(int $amount): string
    {
        return Money::format($amount, $this->currency);
    }

    /** Products of a cancelled order go back on the shelf, and leave it again when the order is taken up again. */
    public function moveTo(string $status): void
    {
        if ($status === $this->status) {
            return;
        }

        DB::transaction(function () use ($status) {
            $back = $status === 'cancelled';
            if ($back || $this->status === 'cancelled') {
                foreach ($this->items()->whereNotNull('product_id')->get() as $item) {
                    $product = Product::whereKey($item->product_id)->whereNotNull('stock');
                    $back ? $product->increment('stock', $item->quantity) : $product->update(['stock' => DB::raw("max(0, stock - {$item->quantity})")]);
                }
            }
            $this->update(['status' => $status]);
        });
    }
}
