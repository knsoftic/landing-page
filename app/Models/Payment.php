<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** What a customer says they have sent. An admin compares it with the own account. */
class Payment extends Model
{
    protected $guarded = ['id'];

    protected $attributes = ['status' => 'waiting'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'reviewed_at' => 'datetime'];
    }

    public function request(): BelongsTo
    {
        return $this->belongsTo(SubdomainRequest::class, 'subdomain_request_id');
    }

    /** Payments that use up their transaction number. */
    public function scopeUsed(Builder $query): void
    {
        $query->whereIn('status', ['waiting', 'accepted']);
    }

    public function money(): string
    {
        return Money::format($this->amount, $this->currency);
    }

    /** "TID 1234 5678" and "tid12345678" are the same number. */
    public static function cleanReference(mixed $typed): string
    {
        return is_string($typed) ? strtoupper(preg_replace('/\s+/u', '', $typed)) : '';
    }
}
