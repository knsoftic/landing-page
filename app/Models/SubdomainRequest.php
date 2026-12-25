<?php

namespace App\Models;

use App\Enums\RequestStatus;
use Database\Factories\SubdomainRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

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

    public function scopePending(Builder $query): void
    {
        $query->where('status', RequestStatus::Pending);
    }

    public function address(): string
    {
        return $this->subdomain.'.'.config('sites.root_domain');
    }
}
