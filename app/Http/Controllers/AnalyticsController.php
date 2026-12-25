<?php

namespace App\Http\Controllers;

use App\Models\Site;
use App\Support\Report;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function __invoke(Request $request, Site $site): View
    {
        $days = $request->integer('days');
        $report = new Report($site, isset(Report::RANGES[$days]) ? $days : 30);
        $only = $request->input('only') === 'clicks' ? 'clicks' : 'all';

        return view('services.analytics', [
            'site' => $site,
            'report' => $report,
            'daily' => $report->daily(),
            'only' => $only,
            'activity' => $report->events()
                ->when($only === 'clicks', fn ($query) => $query->where('type', 'click'))
                ->latest('id')->paginate(25)->withQueryString()->fragment('activity'),
        ]);
    }
}
