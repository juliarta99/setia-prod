<?php

namespace App\Http\Controllers;

use App\Models\MlRfmSegment;
use App\Support\Queries;
use Illuminate\Http\Request;

class PriorityController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'urgensi' => ['nullable', 'in:KRITIS,TINGGI,SEDANG,RUTIN,SEMUA'], 'segmen' => ['nullable', 'string', 'max:16'],
            'nilai' => ['nullable', 'in:TINGGI,SEDANG,RENDAH'], 'risiko' => ['nullable', 'in:TINGGI,SEDANG,RENDAH'],
            'sel' => ['nullable', 'string', 'max:32'], 'tampilkan' => ['nullable', 'in:terbuka,semua'],
        ]);
        $hasCell = isset($f['nilai']) || isset($f['risiko']);
        $urg = $f['urgensi'] ?? ($hasCell ? 'SEMUA' : null);
        $urgencies = match ($urg) {
            null => ['KRITIS', 'TINGGI'], 'SEMUA' => ['KRITIS', 'TINGGI', 'SEDANG', 'RUTIN'], default => [$urg],
        };
        $q = Queries::queue(($f['tampilkan'] ?? 'terbuka') === 'terbuka', $urgencies);
        foreach (['segmen' => 'segment_code', 'nilai' => 'value_tier', 'risiko' => 'risk_level', 'sel' => 'rfm_segment_code'] as $k => $col) {
            if (! empty($f[$k])) {
                $q->where("customer_ml_profiles.$col", $f[$k]);
            }
        }

        return view('pages.priority', [
            'rows' => $q->paginate(25)->withQueryString(),
            'filters' => $f + ['urgensi' => $urg],
            'rules' => Queries::priorityRules(),
            'counts' => Queries::priorityCounts(),
            'sla' => Queries::slaLabels(),
            'rfmSegments' => MlRfmSegment::orderBy('sort_order')->get(),
        ]);
    }
}
