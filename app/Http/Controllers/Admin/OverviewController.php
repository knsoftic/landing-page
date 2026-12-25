<?php

namespace App\Http\Controllers\Admin;

use App\Builder\Templates;
use App\Http\Controllers\Controller;
use App\Models\Activity;
use App\Models\Payment;
use App\Models\Site;
use App\Models\SiteEvent;
use App\Models\SubdomainRequest;
use App\Models\User;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** The first page of the admin panel: how things stand and what waits for an answer. */
class OverviewController extends Controller
{
    private const DAYS = 30;

    public function __invoke(): View
    {
        SubdomainRequest::closeLate();
        $today = CarbonImmutable::now(config('sites.time_zone'))->startOfDay();
        $week = $today->subDays(6)->utc();
        $labels = Templates::all();

        return view('admin.overview', [
            'numbers' => [
                ['Users', User::count(), User::where('created_at', '>=', $week)->count().' new in 7 days', route('admin.users.index')],
                ['Websites', Site::count(), Site::online()->count().' online', route('admin.websites.index')],
                ['Visitors today', $this->visitors()->where('created_at', '>=', $today->utc())->distinct()->count('visitor'), 'on all websites', null],
                ['Money received', implode(' + ', $this->income()) ?: Money::format(0, 'PKR'), 'for names', route('admin.requests.index', ['status' => 'approved'])],
            ],
            'waiting' => array_filter([
                ['requests', SubdomainRequest::pending()->count(), 'request waits for your answer', 'requests wait for your answer', route('admin.requests.index')],
                ['users', User::whereNull('email_verified_at')->where('is_admin', false)->count(), 'person has not confirmed the email', 'people have not confirmed their email', route('admin.users.index', ['show' => 'unconfirmed'])],
                ['templates', Site::whereNull('draft')->count(), 'website has no design yet', 'websites have no design yet', route('admin.websites.index', ['show' => 'unpublished'])],
            ], fn (array $row) => $row[1] > 0),
            'visits' => $this->perDay($this->visitors(), 'count(distinct visitor)', $today),
            'joined' => $this->perDay(User::toBase(), 'count(*)', $today),
            'activity' => Activity::with(['user', 'admin', 'site' => fn ($query) => $query->select(['id', 'user_id', 'subdomain'])])->latest('updated_at')->latest('id')->limit(12)->get(),
            'users' => User::withCount('sites')->latest('id')->limit(6)->get(),
            'templates' => Site::whereNotNull('template')->toBase()->selectRaw('template, count(*) as sites')->groupBy('template')->orderByDesc('sites')->limit(6)->get()
                ->map(fn ($row) => ['key' => $row->template, 'label' => $labels[$row->template]['label'] ?? $row->template, 'sites' => (int) $row->sites]),
        ]);
    }

    private function visitors(): Builder
    {
        return SiteEvent::toBase()->where('type', 'view');
    }

    /** @return list<string> */
    private function income(): array
    {
        return Payment::where('status', 'accepted')->toBase()->selectRaw('currency, sum(amount) as total')->groupBy('currency')->get()
            ->map(fn ($row) => Money::format((int) $row->total, $row->currency))->all();
    }

    /** One number for every day, also for the days on which nothing happened. */
    private function perDay(Builder $query, string $count, CarbonImmutable $today): Collection
    {
        $from = $today->subDays(self::DAYS - 1);
        $found = $query->where('created_at', '>=', $from->utc())
            ->selectRaw("date(created_at, '{$from->utcOffset()} minutes') as day, {$count} as total")->groupBy('day')->pluck('total', 'day');

        return collect(range(0, self::DAYS - 1))->map(fn (int $offset) => ['day' => $day = $from->addDays($offset), 'total' => (int) ($found[$day->toDateString()] ?? 0)]);
    }
}
