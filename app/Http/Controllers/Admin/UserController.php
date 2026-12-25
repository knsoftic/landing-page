<?php

namespace App\Http\Controllers\Admin;

use App\Actions\DeleteUser;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

use function Illuminate\Support\defer;

class UserController extends Controller
{
    public const FILTERS = ['all' => 'All', 'websites' => 'With a website', 'unconfirmed' => 'Email not confirmed', 'off' => 'Switched off', 'admins' => 'Admins'];

    public const SORTS = ['new' => 'Newest first', 'seen' => 'Last seen first', 'websites' => 'Most websites first', 'name' => 'By name'];

    public function index(Request $request): View
    {
        $filter = isset(self::FILTERS[$request->query('show')]) ? $request->query('show') : 'all';
        $sort = isset(self::SORTS[$request->query('sort')]) ? $request->query('sort') : 'new';
        $search = trim((string) $request->query('q'));

        $users = $this->filtered($filter)
            ->withCount('sites')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => Search::in($query, ['name', 'email', 'phone', 'last_ip'], $search)
                ->orWhereHas('sites', fn (Builder $site) => Search::in($site, ['subdomain'], $search))));
        match ($sort) {
            'seen' => $users->orderByDesc('last_seen_at'),
            'websites' => $users->orderByDesc('sites_count'),
            'name' => $users->orderByRaw('lower(name)'),
            default => null,
        };

        return view('admin.users', [
            'users' => $users->latest('id')->paginate(30)->withQueryString(),
            'filter' => $filter,
            'sort' => $sort,
            'search' => $search,
            'counts' => array_map(fn (string $key) => $this->filtered($key)->count(), array_combine(array_keys(self::FILTERS), array_keys(self::FILTERS))),
        ]);
    }

    private function filtered(string $filter): Builder
    {
        return match ($filter) {
            'websites' => User::has('sites'),
            'unconfirmed' => User::whereNull('email_verified_at'),
            'off' => User::whereNotNull('disabled_at'),
            'admins' => User::where('is_admin', true),
            default => User::query(),
        };
    }

    public function show(User $user): View
    {
        return view('admin.user', [
            'user' => $user,
            'sites' => $user->sites()->short()->latest('id')
                ->withCount(['events as views_count' => fn (Builder $query) => $query->where('type', 'view')->where('created_at', '>=', now()->subDays(30)), 'orders'])
                ->get(),
            'orders' => $user->subdomainRequests()->with('payments')->latest('id')->get(),
            'paid' => $this->paid($user),
            'logins' => $user->activities()->where('type', 'login')->whereNull('admin_id')->sum('times'),
            'activity' => $user->activities()->with(['admin', 'site'])->latest('updated_at')->latest('id')->paginate(25)->fragment('activity'),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->notAnAdmin($user);
        $request->merge(['email' => Str::lower(trim((string) $request->string('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'regex:/\A\+?[0-9][0-9 ()\-]{6,24}\z/'],
        ], ['email.unique' => 'Another account already uses this email.', 'phone.regex' => 'This does not look like a phone number.']);

        $user->fill($data);
        if (! $user->isDirty()) {
            return back()->with('status', 'Nothing was changed.');
        }
        $changes = implode(', ', array_map(fn (string $key) => ($user->getOriginal($key) ?: 'none').' → '.($user->$key ?: 'none'), array_keys($user->getDirty())));
        $newEmail = $user->isDirty('email');
        if ($newEmail) {
            $user->email_verified_at = null;
        }
        $user->save();
        Activity::record('user.changed', $user, detail: $changes);
        if ($newEmail) {
            defer(fn () => $user->sendEmailVerificationNotification());
        }

        return back()->with('status', $newEmail ? "Saved. We sent a confirmation link to {$user->email}." : 'Saved.');
    }

    public function confirm(User $user): RedirectResponse
    {
        // An admin's email must be confirmed from the inbox, because password reset links go there.
        abort_if($user->is_admin, 403);
        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            Activity::record('user.confirmed', $user);
        }

        return back()->with('status', "{$user->email} is confirmed.");
    }

    public function disable(Request $request, User $user): RedirectResponse
    {
        $this->notAnAdmin($user);
        $note = $request->validate(['note' => ['nullable', 'string', 'max:300']])['note'] ?? null;

        // A new token ends "Stay logged in" on every device.
        $user->forceFill(['disabled_at' => now(), 'disabled_note' => $note, 'remember_token' => Str::random(60)])->save();
        DB::table('sessions')->where('user_id', $user->id)->delete();
        Activity::record('user.disabled', $user);

        return back()->with('status', "{$user->name} cannot log in any more, and the websites of this account are offline.");
    }

    public function enable(User $user): RedirectResponse
    {
        $user->forceFill(['disabled_at' => null, 'disabled_note' => null])->save();
        Activity::record('user.enabled', $user);

        return back()->with('status', "{$user->name} can log in again, and the websites are back online.");
    }

    public function resetLink(User $user): RedirectResponse
    {
        abort_if($user->is_admin || $user->disabled_at, 403);
        Activity::record('user.reset_sent', $user);
        defer(fn () => Password::sendResetLink(['email' => $user->email]));

        return back()->with('status', "A link to choose a new password is on its way to {$user->email}.");
    }

    /** Makes somebody an admin, or takes the rights away. Asks for the password, because an admin can do everything. */
    public function rights(Request $request, User $user): RedirectResponse
    {
        abort_if($user->is($request->user()), 403);
        $admin = $request->validateWithBag('rights', [
            'admin' => ['required', 'boolean'],
            'your_password' => ['required', 'string', 'current_password'],
        ], ['your_password.*' => 'This is not your password.'])['admin'];

        if ($admin && (! $user->hasVerifiedEmail() || $user->disabled_at)) {
            throw ValidationException::withMessages(['your_password' => 'Only an active account with a confirmed email can become an admin.'])->errorBag('rights');
        }
        $user->forceFill(['is_admin' => $admin])->save();
        Activity::record($admin ? 'user.promoted' : 'user.demoted', $user);

        return back()->with('status', $admin ? "{$user->name} is an admin now." : "{$user->name} is not an admin any more.");
    }

    public function destroy(Request $request, User $user, DeleteUser $delete): RedirectResponse
    {
        $this->notAnAdmin($user);
        $typed = Str::lower(trim((string) $request->string('confirm_email')));
        if ($typed !== $user->email) {
            throw ValidationException::withMessages(['confirm_email' => 'Type the email of this account exactly as it is shown.'])->errorBag('delete');
        }

        $about = "{$user->name} ({$user->email})";
        $sites = $user->sites()->pluck('subdomain')->all();
        $detail = $about.($sites ? ', websites: '.implode(', ', $sites) : '').(($paid = $this->paid($user)) ? ', had paid '.implode(' + ', $paid) : '');
        $delete($user);
        Activity::record('user.deleted', $request->user(), detail: $detail);

        return redirect()->route('admin.users.index')->with('status', "The account of {$about} is deleted.");
    }

    private function notAnAdmin(User $user): void
    {
        abort_if($user->is_admin, 403, 'Take away the admin rights first.');
    }

    /** @return list<string> The money that has arrived from this person, one text per currency */
    private function paid(User $user): array
    {
        return Payment::where('status', 'accepted')->whereRelation('request', 'user_id', $user->id)->toBase()
            ->selectRaw('currency, sum(amount) as total')->groupBy('currency')->get()
            ->map(fn ($row) => Money::format((int) $row->total, $row->currency))->all();
    }
}
