<?php

namespace App\Services;

use App\Models\MlAssociationRule;
use Illuminate\Support\Facades\DB;

/** Rekomendasi produk: ML service, atau cadangan dari DB bila ML service mati (CLAUDE.md §3 aturan 7). */
class RecommendationService
{
    public function __construct(private MlClient $ml) {}

    /** @return array{source:string, items:array} */
    public function forItems(array $items, int $topN = 5): array
    {
        $items = array_values(array_unique(array_filter($items)));
        if (! $items) {
            return ['source' => 'none', 'items' => []];
        }
        $res = $this->ml->recommend($items, $topN);
        if ($res && isset($res['recommendations'])) {
            return ['source' => 'ml', 'items' => $res['recommendations']];
        }

        return ['source' => 'db', 'items' => $this->fromDatabase($items, $topN)];
    }

    /** Logika sama dengan recommend_from_rules() di ML service, memakai salinan rules di DB. */
    public function fromDatabase(array $items, int $topN = 5): array
    {
        $cart = array_flip($items);
        $best = [];
        $candidates = MlAssociationRule::query()
            ->where(function ($q) use ($items) {
                foreach ($items as $it) {
                    $q->orWhereJsonContains('antecedents', $it);
                }
            })->get();
        foreach ($candidates as $r) {
            if (array_diff($r->antecedents, $items)) {
                continue;
            }
            foreach ($r->consequents as $c) {
                if (isset($cart[$c])) {
                    continue;
                }
                $score = [$r->lift, $r->confidence];
                if (! isset($best[$c]) || $score > $best[$c]['score']) {
                    $best[$c] = ['score' => $score, 'rule' => $r];
                }
            }
        }
        uasort($best, fn ($a, $b) => $b['score'] <=> $a['score']);
        $out = [];
        foreach ($best as $product => $b) {
            $out[] = ['product' => $product, 'confidence' => round($b['rule']->confidence, 4), 'lift' => round($b['rule']->lift, 2),
                'because_of' => $b['rule']->antecedents, 'source' => 'association_rule'];
        }
        foreach (DB::table('ml_popular_products')->orderBy('rank')->pluck('description') as $p) {
            if (! isset($cart[$p]) && ! isset($best[$p])) {
                $out[] = ['product' => $p, 'confidence' => null, 'lift' => null, 'because_of' => [], 'source' => 'popular'];
            }
        }

        return array_slice($out, 0, $topN);
    }
}
