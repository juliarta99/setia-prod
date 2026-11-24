<?php

namespace App\Http\Controllers;

use App\Models\MlAssociationRule;
use App\Services\RecommendationService;
use Illuminate\Http\Request;

class RecommendationController extends Controller
{
    public function index(Request $request, RecommendationService $recs)
    {
        $items = array_values(array_filter((array) $request->query('items', [])));

        return view('pages.recommendations', [
            'items' => $items,
            'result' => $items ? $recs->forItems($items, 8) : null,
            'top' => MlAssociationRule::orderByDesc('lift')->limit(15)->get(),
            'n' => MlAssociationRule::count(),
        ]);
    }

    /** JSON untuk panel rekomendasi di form invoice. */
    public function cart(Request $request, RecommendationService $recs)
    {
        $items = array_values(array_filter((array) $request->input('items', [])));

        return response()->json($recs->forItems($items, 5));
    }
}
