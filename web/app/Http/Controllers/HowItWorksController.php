<?php

namespace App\Http\Controllers;

use App\Models\MlModelVersion;
use App\Models\MlRfmSegment;
use App\Support\Queries;

class HowItWorksController extends Controller
{
    public function __invoke()
    {
        return view('pages.how-it-works', [
            'meta' => MlModelVersion::where('status', 'active')->value('metadata'),
            'rules' => Queries::priorityRules(), 'counts' => Queries::priorityCounts(),
            'rfm' => MlRfmSegment::orderBy('sort_order')->get(),
        ]);
    }
}
