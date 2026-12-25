<?php

namespace App\Store;

use App\Models\Site;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/** The numbers on the first page of the store admin. Cancelled orders do not count. */
class Sales
{
    public const DAYS = 30;

    private readonly CarbonImmutable $from;

    private readonly string $currency;

    public function __construct(private readonly Site $site)
    {
        $this->from = CarbonImmutable::now(config('sites.time_zone'))->startOfDay()->subDays(self::DAYS - 1);
        $this->currency = $site->storeSettings()['currency'];
    }

    /** One row for every day, also for the days without an order. */
    public function daily(): Collection
    {
        $minutes = $this->from->utcOffset();
        $found = $this->site->orders()->counted()->where('currency', $this->currency)->where('created_at', '>=', $this->from->utc())->toBase()
            ->selectRaw("date(created_at, '{$minutes} minutes') as day, count(*) as orders, sum(total) as total")
            ->groupBy('day')->get()->keyBy('day');

        return collect(range(0, self::DAYS - 1))->map(function (int $offset) use ($found) {
            $day = $this->from->addDays($offset);
            $row = $found[$day->toDateString()] ?? null;

            return ['day' => $day, 'orders' => (int) ($row->orders ?? 0), 'total' => (int) ($row->total ?? 0)];
        });
    }

    /** The products people bought most often. */
    public function best(int $limit = 5): Collection
    {
        return $this->site->orders()->counted()->where('orders.created_at', '>=', $this->from->utc())->toBase()
            ->join('order_items', 'order_items.order_id', '=', 'orders.id')
            ->selectRaw('order_items.name as name, sum(order_items.quantity) as times')
            ->groupBy('order_items.name')->orderByDesc('times')->limit($limit)->get();
    }
}
