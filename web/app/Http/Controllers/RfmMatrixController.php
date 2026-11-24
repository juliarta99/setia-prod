<?php

namespace App\Http\Controllers;

use App\Models\CustomerMlProfile;
use App\Models\MlModelVersion;
use App\Models\MlRfmSegment;
use App\Support\Queries;
use App\Support\Setia;
use Illuminate\Http\Request;

class RfmMatrixController extends Controller
{
    public function index(Request $request)
    {
        $sel = $request->validate(['r' => ['nullable', 'integer', 'between:1,5'], 'fm' => ['nullable', 'integer', 'between:1,5']]);
        $stats = CustomerMlProfile::selectRaw('rfm_segment_code, count(*) n, avg(churn_probability) p, sum(monetary) rev, avg(monetary) avg_m')
            ->groupBy('rfm_segment_code')->get()->keyBy('rfm_segment_code');
        $total = max(1, (int) $stats->sum('n'));
        $revenue = max(1, (float) $stats->sum('rev'));
        $rows = null;
        $cell = null;
        if (isset($sel['r'], $sel['fm'])) {
            $cell = Setia::rfmCells()["{$sel['r']},{$sel['fm']}"] ?? null;
            $rows = Queries::profiles()->where('r_score', $sel['r'])->where('fm_score', $sel['fm'])
                ->orderBy('urgency_order')->orderByDesc('expected_loss')->paginate(25)->withQueryString();
        }

        return view('pages.matrix', [
            'counts' => Queries::rfmCounts(), 'sel' => isset($sel['r'], $sel['fm']) ? $sel : null, 'cell' => $cell,
            'segments' => MlRfmSegment::orderBy('sort_order')->get(), 'stats' => $stats, 'total' => $total,
            'revenue' => $revenue, 'rows' => $rows,
            'edges' => MlModelVersion::where('status', 'active')->value('rfm_edges'),
        ]);
    }
}
