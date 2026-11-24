<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use Illuminate\Http\Request;

class LookupController extends Controller
{
    public function products(Request $request)
    {
        $q = trim((string) $request->query('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(Product::where('is_active', true)
            ->where(fn ($w) => $w->where('description', 'like', "%{$q}%")->orWhere('stock_code', 'like', "{$q}%"))
            ->orderBy('description')->limit(12)->get(['stock_code', 'description', 'unit_price']));
    }

    public function customers(Request $request)
    {
        $q = preg_replace('/\D/', '', (string) $request->query('q'));
        if ($q === '') {
            return response()->json([]);
        }

        return response()->json(Customer::with('profile:customer_id,segment_code,urgency')
            ->where('id', 'like', "{$q}%")->orderBy('id')->limit(10)->get(['id', 'country'])
            ->map(fn ($c) => ['id' => $c->id, 'country' => $c->country, 'segment' => $c->profile?->segment_code, 'urgency' => $c->profile?->urgency]));
    }
}
