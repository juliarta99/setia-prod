<?php

namespace App\Http\Controllers;

use App\Models\MlRfmSegment;
use App\Services\MlClient;
use App\Support\Queries;
use Illuminate\Http\Request;

class SimulationController extends Controller
{
    /** Preset = pelanggan nyata paling khas untuk tiap kasus notebook §6.3 (PANDUAN_DEMO §4.3). Nilai fitur: recency, frequency, monetary, avg_basket_value, unique_products, tenure_days */
    public const PRESETS = [
        'A' => ['Loyal dan aman', [17, 12, 4308, 16.7, 148, 551]],
        'B' => ['Loyal tetapi risiko churn TINGGI', [416, 15, 4390, 9.7, 285, 312]],
        'C' => ['Loyal dengan risiko SEDANG', [12, 8, 1820, 19.8, 65, 651]],
        'D' => ['Potensial yang sedang menjauh', [429, 3, 1185, 15.8, 69, 147]],
        'E' => ['Segmen berisiko tetapi risiko churn RENDAH', [46, 4, 1049, 3.9, 218, 218]],
        'F' => ['Pelanggan baru yang menjanjikan', [10, 3, 642, 16.5, 30, 53]],
        'G' => ['Pelanggan baru yang hampir hilang', [88, 1, 162, 23.1, 7, 0]],
        'H' => ['Hilang dan bernilai kecil', [433, 1, 241, 17.2, 14, 0]],
    ];

    public const FIELDS = ['recency' => 'Hari sejak belanja terakhir', 'frequency' => 'Jumlah invoice',
        'monetary' => 'Total belanja (£)', 'avg_basket_value' => 'Rata-rata nilai per baris (£)',
        'unique_products' => 'Jumlah produk berbeda', 'tenure_days' => 'Hari antara belanja pertama & terakhir'];

    public function index(Request $request, MlClient $ml)
    {
        $preset = $request->query('preset');
        $input = null;
        $result = null;
        if ($preset && isset(self::PRESETS[$preset])) {
            $input = array_combine(array_keys(self::FIELDS), self::PRESETS[$preset][1]);
        } elseif ($request->has('recency')) {
            $input = $request->validate([
                'recency' => ['required', 'integer', 'min:0', 'max:3000'], 'frequency' => ['required', 'integer', 'min:1', 'max:1000'],
                'monetary' => ['required', 'numeric', 'min:1'], 'avg_basket_value' => ['required', 'numeric', 'min:0.01'],
                'unique_products' => ['required', 'integer', 'min:1'], 'tenure_days' => ['required', 'integer', 'min:0', 'max:3000'],
            ]);
            if ($input['frequency'] == 1 && $input['tenure_days'] > 0) {
                return back()->withInput()->withErrors(['tenure_days' => 'Pelanggan yang baru sekali belanja harus punya selisih hari 0.']);
            }
        }
        if ($input) {
            $result = $ml->predict($input);
            if ($result === null) {
                session()->now('error', 'ML service tidak merespons. Simulasi butuh ML service yang menyala (lihat menu Model).');
            }
        }

        return view('pages.simulation', [
            'presets' => self::PRESETS, 'fields' => self::FIELDS, 'input' => $input, 'preset' => $preset,
            'result' => $result, 'sla' => Queries::slaLabels(), 'rfm' => MlRfmSegment::pluck('name_en', 'code'),
        ]);
    }
}
