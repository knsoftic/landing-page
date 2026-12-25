<?php

namespace App\Models;

use App\Enums\RequestStatus;
use App\Support\Money;
use App\Support\NamePrice;
use Database\Factories\SubdomainRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SubdomainRequest extends Model
{
    /** @use HasFactory<SubdomainRequestFactory> */
    use HasFactory;

    protected $fillable = ['subdomain', 'purpose'];

    protected $attributes = ['status' => RequestStatus::Pending->value];

    protected function casts(): array
    {
        return [
            'status' => RequestStatus::class,
            'reviewed_at' => 'datetime',
            'pay_until' => 'datetime',
            'price' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class)->latestOfMany();
    }

    public function scopePending(Builder $query): void
    {
        $query->where('status', RequestStatus::Pending);
    }

    /** Orders that hold their name: waiting for the payment or for an admin. */
    public function scopeOpen(Builder $query): void
    {
        $query->where(fn (Builder $query) => $query->where('status', RequestStatus::Pending)
            ->orWhere(fn (Builder $query) => $query->where('status', RequestStatus::Unpaid)->where('pay_until', '>', now())));
    }

    /** Closes the orders nobody paid in time. Runs before lists are shown, because nothing on the server does it on a schedule. */
    public static function closeLate(): void
    {
        self::where('status', RequestStatus::Unpaid)->where('pay_until', '<=', now())->update([
            'status' => RequestStatus::Cancelled,
            'rejection_reason' => 'The payment did not arrive within '.NamePrice::HOLD_DAYS.' days.',
        ]);
    }

    public function priceText(): string
    {
        return $this->price ? Money::format($this->price, $this->currency) : 'No cost';
    }

    public function address(): string
    {
        return $this->subdomain.'.'.config('sites.root_domain');
    }
}
