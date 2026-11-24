<?php

namespace App\Http\Controllers;

use App\Models\CustomerMlProfile;
use App\Models\MlRfmSegment;
use App\Models\MlSegment;

class SegmentController extends Controller
{
    public function index()
    {
        $segments = MlSegment::orderBy('sort_order')->get();
        $live = CustomerMlProfile::selectRaw('segment_code, count(*) n, sum(monetary) rev, avg(churn_probability) p')
            ->groupBy('segment_code')->get()->keyBy('segment_code');
        $total = max(1, (int) $live->sum('n'));
        $revenue = max(1, (float) $live->sum('rev'));
        $cross = CustomerMlProfile::selectRaw('segment_code, rfm_segment_code, count(*) n')->groupBy('segment_code', 'rfm_segment_code')->get();
        $risk = CustomerMlProfile::selectRaw('segment_code, risk_level, count(*) n')->groupBy('segment_code', 'risk_level')->get();
        $crossMap = [];
        foreach ($cross as $c) {
            $crossMap[$c->segment_code][$c->rfm_segment_code] = (int) $c->n;
        }
        $riskMap = [];
        foreach ($risk as $c) {
            $riskMap[$c->segment_code][$c->risk_level] = (int) $c->n;
        }

        return view('pages.segments', [
            'segments' => $segments, 'live' => $live, 'total' => $total, 'revenue' => $revenue,
            'cross' => $crossMap, 'riskMap' => $riskMap, 'rfm' => MlRfmSegment::orderBy('sort_order')->get(),
        ]);
    }
}
