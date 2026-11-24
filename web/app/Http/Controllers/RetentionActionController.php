<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\RetentionAction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class RetentionActionController extends Controller
{
    public function store(Request $request, Customer $customer)
    {
        $data = $request->validate([
            'channel' => ['required', 'in:'.implode(',', array_keys(RetentionAction::CHANNELS))],
            'status' => ['required', 'in:'.implode(',', array_keys(RetentionAction::STATUSES))],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $p = $customer->profile;
        $days = $p ? DB::table('ml_priority_rules')->where('urgency', $p->urgency)->value('sla_days') : null;
        RetentionAction::create($data + [
            'customer_id' => $customer->id, 'user_id' => $request->user()->id,
            'urgency_at_action' => $p?->urgency, 'rfm_segment_code' => $p?->rfm_segment_code,
            'due_at' => $days ? now()->addDays($days)->toDateString() : null,
            'done_at' => in_array($data['status'], ['dihubungi', 'berhasil', 'tidak_respons']) ? now() : null,
        ]);

        return back()->with('success', "Tindakan untuk pelanggan #{$customer->id} dicatat. Pelanggan ini keluar dari antrean terbuka.");
    }
}
