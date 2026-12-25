<?php

namespace App\Models;

use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Discount extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'ends_on' => 'date', 'value' => 'integer', 'minimum' => 'integer', 'limit' => 'integer', 'used' => 'integer'];
    }

    public function scopeUsable(Builder $query): void
    {
        $query->where('is_active', true)
            ->where(fn (Builder $query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', now(config('sites.time_zone'))->toDateString()))
            ->where(fn (Builder $query) => $query->whereNull('limit')->orWhereColumn('used', '<', 'limit'));
    }

    public function off(int $subtotal): int
    {
        return min($subtotal, $this->type === 'percent' ? intdiv($subtotal * $this->value, 100) : $this->value);
    }

    public function valueText(string $currency): string
    {
        return $this->type === 'percent' ? "{$this->value}%" : Money::format($this->value, $currency);
    }
}
