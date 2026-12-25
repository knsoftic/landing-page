<?php

namespace App\Support;

use App\Models\Site;
use App\Models\SiteEvent;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** The numbers on the analytics page of one website. */
class Report
{
    public const RANGES = [7 => '7 days', 30 => '30 days', 90 => '90 days'];

    public readonly CarbonImmutable $from;

    public function __construct(private readonly Site $site, public readonly int $days)
    {
        $this->from = CarbonImmutable::now(config('sites.time_zone'))->startOfDay()->subDays($days - 1);
    }

    /** Events since the first day, or in the time before that when $before is true. */
    public function events(bool $before = false): Builder
    {
        $query = SiteEvent::where('site_id', $this->site->id);

        return $before
            ? $query->where('created_at', '>=', $this->from->subDays($this->days)->utc())->where('created_at', '<', $this->from->utc())
            : $query->where('created_at', '>=', $this->from->utc());
    }

    /** @return array<string, array{label: string, value: int, change: ?int}> */
    public function totals(): array
    {
        $count = fn (bool $before) => $this->events($before)->toBase()->selectRaw(
            "count(distinct visitor) as visitors, count(case when type = 'view' then 1 end) as views, count(case when type = 'click' then 1 end) as clicks, count(case when type = 'cart' then 1 end) as carts, count(case when type = 'order' then 1 end) as orders",
        )->first();
        $now = $count(false);
        // Older events are deleted, so the longest range has nothing to compare with.
        $before = $this->days * 2 <= SiteEvent::KEEP_DAYS ? $count(true) : null;

        $totals = [];
        $store = $this->site->store === null ? [] : ['carts' => 'Put in the cart', 'orders' => 'Orders'];
        foreach (['visitors' => 'Visitors', 'views' => 'Page views', 'clicks' => 'Button clicks'] + $store as $key => $label) {
            $old = (int) ($before->$key ?? 0);
            $totals[$key] = ['label' => $label, 'value' => (int) $now->$key, 'change' => $old ? (int) round(($now->$key - $old) / $old * 100) : null];
        }

        return $totals;
    }

    /** One row for every day, also for the days without a visitor. */
    public function daily(): Collection
    {
        $minutes = $this->from->utcOffset();
        $found = $this->events()->toBase()
            ->selectRaw("date(created_at, '{$minutes} minutes') as day, count(distinct visitor) as visitors, count(case when type = 'view' then 1 end) as views, count(case when type = 'click' then 1 end) as clicks")
            ->groupBy('day')->get()->keyBy('day');

        return collect(range(0, $this->days - 1))->map(function (int $offset) use ($found) {
            $day = $this->from->addDays($offset);
            $row = $found[$day->toDateString()] ?? null;

            return ['day' => $day, 'visitors' => (int) ($row->visitors ?? 0), 'views' => (int) ($row->views ?? 0), 'clicks' => (int) ($row->clicks ?? 0)];
        });
    }

    /** The most used values of a column with their number of visitors, for example the countries. */
    public function top(string $column, string $type = 'view', int $limit = 8): Collection
    {
        return $this->events()->toBase()->where('type', $type)->whereNotNull($column)
            ->selectRaw("{$column} as name, count(distinct visitor) as people, count(*) as times")
            ->groupBy($column)->orderByDesc('people')->orderByDesc('times')->limit($limit)->get();
    }

    /** Everything that was pressed, with the last time somebody did. */
    public function buttons(int $limit = 20): Collection
    {
        return $this->events()->toBase()->where('type', 'click')
            ->selectRaw('label, target, count(*) as times, count(distinct visitor) as people, max(created_at) as last')
            ->groupBy('label', 'target')->orderByDesc('times')->limit($limit)->get();
    }

    /** The end of the scale: a round number that can be cut in half. */
    public static function ceiling(int $highest): int
    {
        for ($size = 1; ; $size *= 10) {
            foreach ([2, 4, 6, 10] as $step) {
                if ($step * $size >= $highest) {
                    return max(4, $step * $size);
                }
            }
        }
    }
}
