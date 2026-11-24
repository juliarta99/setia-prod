<?php

namespace App\Http\Controllers;

use App\Models\CustomerMlProfile;
use App\Models\MlSegment;
use App\Support\Queries;

class OverviewController extends Controller
{
    public function index()
    {
        $byUrgency = CustomerMlProfile::selectRaw('urgency, count(*) n, sum(expected_loss) loss')->groupBy('urgency')->get()->keyBy('urgency');
        $total = (int) $byUrgency->sum('n');
        $kpi = [
            'total' => $total,
            'kritis' => (int) ($byUrgency['KRITIS']->n ?? 0),
            'tinggi' => (int) ($byUrgency['TINGGI']->n ?? 0),
            'loss' => (float) (($byUrgency['KRITIS']->loss ?? 0) + ($byUrgency['TINGGI']->loss ?? 0)),
            'risk_high' => CustomerMlProfile::where('risk_level', 'TINGGI')->count(),
        ];

        return view('pages.overview', [
            'kpi' => $kpi,
            'queue' => Queries::queue()->limit(10)->get(),
            'counts' => Queries::rfmCounts(),
            'segments' => MlSegment::orderBy('sort_order')->get(),
            'lastScore' => CustomerMlProfile::max('scored_at'),
        ]);
    }
}
