<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Invoice;
use App\Models\MlPredictionLog;
use App\Models\MlRfmSegment;
use App\Models\RetentionAction;
use App\Services\MlClient;
use App\Services\RecommendationService;
use App\Support\Queries;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'q' => ['nullable', 'string', 'max:20'], 'segmen' => ['nullable', 'string', 'max:16'],
            'risiko' => ['nullable', 'in:TINGGI,SEDANG,RENDAH'], 'urgensi' => ['nullable', 'in:KRITIS,TINGGI,SEDANG,RUTIN'],
            'sel' => ['nullable', 'string', 'max:32'], 'urut' => ['nullable', 'in:urgensi,belanja,peluang,terakhir'],
        ]);
        $q = Queries::profiles();
        if (! empty($f['q'])) {
            $q->where('customer_ml_profiles.customer_id', 'like', preg_replace('/\D/', '', $f['q']).'%');
        }
        foreach (['segmen' => 'segment_code', 'risiko' => 'risk_level', 'urgensi' => 'urgency', 'sel' => 'rfm_segment_code'] as $k => $col) {
            if (! empty($f[$k])) {
                $q->where("customer_ml_profiles.$col", $f[$k]);
            }
        }
        match ($f['urut'] ?? 'urgensi') {
            'belanja' => $q->orderByDesc('monetary'),
            'peluang' => $q->orderByDesc('churn_probability'),
            'terakhir' => $q->orderBy('recency'),
            default => $q->orderBy('urgency_order')->orderByDesc('expected_loss'),
        };

        return view('pages.customers', [
            'rows' => $q->paginate(25)->withQueryString(), 'filters' => $f,
            'rfmSegments' => MlRfmSegment::orderBy('sort_order')->get(),
        ]);
    }

    public function show(Customer $customer, RecommendationService $recs)
    {
        $p = $customer->profile()->with(['segment', 'rfm', 'previousRfm'])->first();
        $logs = MlPredictionLog::where('customer_id', $customer->id)->orderByDesc('created_at')->orderByDesc('id')->limit(30)->get();
        $prev = null;
        foreach ($logs->skip(1) as $l) {          // posisi berbeda terakhir sebelum posisi sekarang
            if ($p && ($l->r_score != $p->r_score || $l->fm_score != $p->fm_score)) {
                $prev = ['r' => $l->r_score, 'fm' => $l->fm_score, 'code' => $l->rfm_segment_code, 'at' => $l->created_at];
                break;
            }
        }
        $invoices = Invoice::where('customer_id', $customer->id)
            ->withCount('items')->withSum('items', 'line_total')->orderByDesc('invoice_date')->limit(12)->get();
        $recent = DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.customer_id', $customer->id)->where('invoices.is_cancelled', false)
            ->orderByDesc('invoices.invoice_date')->limit(40)->pluck('invoice_items.description')->unique()->take(10)->values()->all();

        return view('pages.customer', [
            'customer' => $customer, 'p' => $p, 'logs' => $logs, 'prev' => $prev, 'invoices' => $invoices,
            'recs' => $recs->forItems($recent, 5), 'recent' => $recent,
            'topProducts' => Queries::topProducts($customer->id, 10),
            'actions' => RetentionAction::with('user')->where('customer_id', $customer->id)->latest()->get(),
            'sla' => Queries::slaLabels(), 'rfmNames' => MlRfmSegment::pluck('name_id', 'code'),
        ]);
    }

    public function rescore(Customer $customer, MlClient $ml)
    {
        $res = $ml->scoreCustomer($customer->id, 'manual');
        if (! $res) {
            return back()->with('error', 'ML service tidak merespons. Prediksi memakai hasil terakhir. Coba lagi atau cek menu Model.');
        }

        return back()->with('rescore', $res);
    }
}
