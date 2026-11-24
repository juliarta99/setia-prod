<?php

namespace App\Http\Controllers;

use App\Models\MlJobRun;
use App\Models\MlModelVersion;
use App\Services\MlClient;
use Illuminate\Support\Facades\Cache;

class ModelController extends Controller
{
    public function index(MlClient $ml)
    {
        return view('pages.model', [
            'active' => MlModelVersion::where('status', 'active')->first(),
            'versions' => MlModelVersion::orderByDesc('created_at')->limit(10)->get(),
            'runs' => MlJobRun::orderByDesc('id')->limit(15)->get(),
            'health' => $ml->health(true),
        ]);
    }

    public function job(string $job, MlClient $ml)
    {
        abort_unless(in_array($job, ['sync', 'score-all', 'retrain'], true), 404);
        $res = $ml->job($job, $job === 'retrain' ? ['components' => ['churn', 'segment', 'rules']] : []);
        Cache::forget('setia.ml_model');
        if ($res === null) {
            return back()->with('error', 'ML service tidak merespons. Jalankan uvicorn di folder ml-service.');
        }
        $msg = ['sync' => 'Katalog model disinkronkan.', 'score-all' => 'Scoring semua pelanggan berjalan (± 15 detik). Muat ulang halaman untuk melihat hasilnya.',
            'retrain' => 'Retrain berjalan (± 1 menit). Model baru hanya aktif bila lolos quality gate.'][$job];

        return back()->with('success', $msg);
    }
}
