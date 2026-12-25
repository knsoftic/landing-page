<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /** What people read when their account is switched off. */
    public const CLOSED = 'This account is switched off. Please write to us if you think this is a mistake.';

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_admin' => 'boolean',
            'disabled_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    /** Admins whose email is confirmed. Other admins get no mail, because the address could be somebody else's. */
    public function scopeMailableAdmins(Builder $query): void
    {
        $query->where('is_admin', true)->whereNotNull('email_verified_at');
    }

    public function sendPasswordResetNotification(#[\SensitiveParameter] $token): void
    {
        if ($this->is_admin && ! $this->hasVerifiedEmail()) {
            return;
        }

        parent::sendPasswordResetNotification($token);
    }

    public function sites(): HasMany
    {
        return $this->hasMany(Site::class);
    }

    public function activities(): HasMany
    {
        return $this->hasMany(Activity::class);
    }

    public function subdomainRequests(): HasMany
    {
        return $this->hasMany(SubdomainRequest::class);
    }
}
