<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Support\Search;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Throwable;

/** Everything people and admins did, newest first. */
class ActivityController extends Controller
{
    public function __invoke(Request $request): View
    {
        $group = isset(Activity::GROUPS[$request->query('kind')]) ? $request->query('kind') : null;
        $search = trim((string) $request->query('q'));
        $day = $this->day((string) $request->query('day'));

        $activity = Activity::with(['user', 'admin', 'site' => fn ($query) => $query->select(['id', 'user_id', 'subdomain'])])
            ->when($group, fn (Builder $query) => $query->inGroup($group))
            ->when($day, fn (Builder $query) => $query->whereBetween('updated_at', [$day->copy()->utc(), $day->copy()->endOfDay()->utc()]))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $query) => Search::in($query, ['detail', 'ip'], $search)
                ->orWhereHas('user', fn (Builder $user) => Search::in($user, ['name', 'email', 'phone'], $search))
                ->orWhereHas('site', fn (Builder $site) => Search::in($site, ['subdomain'], $search))))
            ->latest('updated_at')->latest('id')->paginate(50)->withQueryString();

        return view('admin.activity', ['activity' => $activity, 'group' => $group, 'search' => $search, 'day' => $day?->toDateString()]);
    }

    /** The start of the day on our own clock. */
    private function day(string $typed): ?Carbon
    {
        try {
            return preg_match('/\A\d{4}-\d{2}-\d{2}\z/', $typed) ? Carbon::createFromFormat('!Y-m-d', $typed, config('sites.time_zone')) : null;
        } catch (Throwable) {
            return null;
        }
    }
}
