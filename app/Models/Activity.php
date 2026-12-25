<?php

namespace App\Models;

use App\Support\Visitor;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/** One line of the log in the admin panel: who did what, when, and from which device. */
class Activity extends Model
{
    public const KEEP_DAYS = 365;

    /** Things like saving in the builder happen every few seconds. Within this time they stay one line with a number. */
    private const TOGETHER_MINUTES = 30;

    public const GROUPS = [
        'login' => 'Logins',
        'account' => 'Accounts',
        'name' => 'Names and payments',
        'design' => 'Designs',
        'site' => 'Websites',
        'store' => 'Stores',
        'admin' => 'Admin',
    ];

    /** Type => [group, text] */
    public const TYPES = [
        'login' => ['login', 'Logged in'],
        'logout' => ['login', 'Logged out'],
        'login.failed' => ['login', 'Wrong password'],
        'login.refused' => ['login', 'Tried to log in, but the account is switched off'],
        'register' => ['account', 'Created the account'],
        'email.confirmed' => ['account', 'Confirmed the email'],
        'email.changed' => ['account', 'Changed the email: :detail'],
        'password.changed' => ['account', 'Changed the password'],
        'password.reset' => ['account', 'Chose a new password with the link from the email'],
        'name.ordered' => ['name', 'Asked for :detail'],
        'name.paid' => ['name', 'Sent a payment for :detail'],
        'name.cancelled' => ['name', 'Cancelled the order for :detail'],
        'name.approved' => ['name', 'Approved :detail'],
        'name.rejected' => ['name', 'Rejected :detail'],
        'name.unpaid' => ['name', 'Did not find the payment for :detail'],
        'design.chosen' => ['design', 'Chose the design “:detail”'],
        'site.edited' => ['site', 'Edited the website'],
        'site.published' => ['site', 'Published the website'],
        'site.discarded' => ['site', 'Threw away the unpublished changes'],
        'picture.added' => ['site', 'Uploaded a picture'],
        'video.added' => ['site', 'Uploaded a video'],
        'store.opened' => ['store', 'Opened a store'],
        'store.changed' => ['store', 'Changed the store settings'],
        'product.added' => ['store', 'Added a product: :detail'],
        'product.changed' => ['store', 'Changed a product: :detail'],
        'product.deleted' => ['store', 'Deleted a product: :detail'],
        'order.changed' => ['store', 'Changed the order :detail'],
        'admin.login_as' => ['admin', 'Logged in as this user'],
        'user.changed' => ['admin', 'Changed the details: :detail'],
        'user.confirmed' => ['admin', 'Confirmed the email by hand'],
        'user.disabled' => ['admin', 'Switched the account off'],
        'user.enabled' => ['admin', 'Switched the account on again'],
        'user.deleted' => ['admin', 'Deleted the account :detail'],
        'user.promoted' => ['admin', 'Made this user an admin'],
        'user.demoted' => ['admin', 'Took away the admin rights'],
        'user.reset_sent' => ['admin', 'Sent a link for a new password'],
        'site.disabled' => ['admin', 'Took the website offline'],
        'site.enabled' => ['admin', 'Put the website online again'],
        'site.deleted' => ['admin', 'Deleted the website :detail'],
        'prices.changed' => ['admin', 'Changed the prices and payment accounts'],
        'smtp.changed' => ['admin', 'Changed the email settings'],
    ];

    protected $guarded = ['id'];

    protected $attributes = ['times' => 1];

    protected function casts(): array
    {
        return ['times' => 'integer'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function site(): BelongsTo
    {
        return $this->belongsTo(Site::class);
    }

    /**
     * Writes a line for the logged in person, or for $about when somebody else did it.
     * A problem with the log must never stop what the person is doing.
     */
    public static function record(string $type, ?User $about = null, ?Site $site = null, ?string $detail = null, bool $together = false): void
    {
        rescue(function () use ($type, $about, $site, $detail, $together) {
            $request = request();
            $me = Auth::user();
            // While an admin uses somebody's account, the session remembers which admin it is.
            $admin = ($request->hasSession() ? $request->session()->get('admin_id') : null)
                ?? ($me && $about && $me->isNot($about) ? $me->id : null);
            $about ??= $me;
            $line = ['type' => $type, 'user_id' => $about?->id, 'admin_id' => $admin, 'site_id' => $site?->id];

            if ($together) {
                $last = self::where($line)->where('updated_at', '>', now()->subMinutes(self::TOGETHER_MINUTES))->latest('id')->first();
                if ($last) {
                    $last->increment('times');

                    return;
                }
            }

            $agent = (string) $request->userAgent();
            self::create($line + [
                'detail' => filled($detail) ? Str::limit($detail, 300, '') : null,
                'ip' => $request->ip(),
                'device' => $agent === '' ? null : Visitor::device($agent),
                'browser' => $agent === '' ? null : Visitor::browser($agent),
                'system' => $agent === '' ? null : Visitor::system($agent),
            ]);

            // Nothing on the server runs on a schedule for this.
            if (random_int(1, 200) === 1) {
                self::where('updated_at', '<', now()->subDays(self::KEEP_DAYS))->delete();
            }
        });
    }

    public function scopeInGroup(Builder $query, string $group): void
    {
        $query->whereIn('type', array_keys(array_filter(self::TYPES, fn (array $type) => $type[0] === $group)));
    }

    public function group(): string
    {
        return self::TYPES[$this->type][0] ?? 'site';
    }

    public function text(): string
    {
        return str_replace(':detail', (string) $this->detail, self::TYPES[$this->type][1] ?? $this->type);
    }

    /** For example "Phone, Chrome, Android". */
    public function from(): string
    {
        return implode(', ', array_filter([$this->device, $this->browser, $this->system]));
    }
}
