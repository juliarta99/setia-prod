<?php

namespace App\Support;

use App\Models\CustomerMlProfile;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/** Query yang dipakai beberapa halaman (DATABASE_SCHEMA.md §8). */
class Queries
{
    /** Antrean prioritas: urgensi KRITIS/TINGGI yang belum ditindaklanjuti, urut urgensi lalu expected loss. */
    public static function queue(bool $onlyOpen = true, array $urgencies = ['KRITIS', 'TINGGI']): Builder
    {
        $q = self::profiles()->whereIn('customer_ml_profiles.urgency', $urgencies);
        if ($onlyOpen) {
            $q->whereNull('ra.customer_id');
        }

        return $q->orderBy('customer_ml_profiles.urgency_order')->orderByDesc('customer_ml_profiles.expected_loss');
    }

    /** Profil + negara + status tindakan terakhir yang masih terbuka. */
    public static function profiles(): Builder
    {
        $open = DB::table('retention_actions')->select('customer_id', DB::raw('max(created_at) as action_at'), DB::raw('max(status) as action_status'))
            ->whereIn('status', ['direncanakan', 'dihubungi'])->groupBy('customer_id');

        return CustomerMlProfile::query()
            ->select('customer_ml_profiles.*', 'customers.country', 'ra.action_at', 'ra.action_status')
            ->join('customers', 'customers.id', '=', 'customer_ml_profiles.customer_id')
            ->leftJoinSub($open, 'ra', 'ra.customer_id', '=', 'customer_ml_profiles.customer_id')
            ->with(['rfm', 'segment']);
    }

    /** ["r,fm" => jumlah] untuk matriks 5×5. */
    public static function rfmCounts(): array
    {
        return CustomerMlProfile::selectRaw('r_score, fm_score, count(*) n')->groupBy('r_score', 'fm_score')->get()
            ->mapWithKeys(fn ($r) => ["{$r->r_score},{$r->fm_score}" => (int) $r->n])->all();
    }

    /** ["VALUE|RISK" => jumlah] untuk matriks prioritas 3×3. */
    public static function priorityCounts(): array
    {
        return CustomerMlProfile::selectRaw('value_tier, risk_level, count(*) n')->groupBy('value_tier', 'risk_level')->get()
            ->mapWithKeys(fn ($r) => ["{$r->value_tier}|{$r->risk_level}" => (int) $r->n])->all();
    }

    /** [VALUE][RISK] => urgency dari ml_priority_rules. */
    public static function priorityRules(): array
    {
        $out = [];
        foreach (DB::table('ml_priority_rules')->get() as $r) {
            $out[$r->value_tier][$r->risk_level] = $r->urgency;
        }

        return $out;
    }

    /** Produk yang paling sering dibeli pelanggan (invoice tidak batal): urut jumlah invoice, lalu kuantitas. */
    public static function topProducts(int $customerId, int $limit = 10)
    {
        return DB::table('invoice_items')->join('invoices', 'invoices.id', '=', 'invoice_items.invoice_id')
            ->where('invoices.customer_id', $customerId)->where('invoices.is_cancelled', false)
            ->groupBy('invoice_items.description')
            ->select('invoice_items.description',
                DB::raw('count(distinct invoice_items.invoice_id) as invoice_count'),
                DB::raw('sum(invoice_items.quantity) as quantity'),
                DB::raw('sum(invoice_items.line_total) as total'),
                DB::raw('max(invoices.invoice_date) as last_at'))
            ->orderByDesc('invoice_count')->orderByDesc('quantity')
            ->limit($limit)->get();
    }

    public static function slaLabels(): array
    {
        return DB::table('ml_priority_rules')->pluck('sla_label', 'urgency')->all();
    }
}
