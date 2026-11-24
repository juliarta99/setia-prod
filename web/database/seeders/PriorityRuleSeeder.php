<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** 9 aturan urgensi = nilai (FM) × risiko churn (notebook §6.1). Ditimpa `setia:sync` dari metadata. */
class PriorityRuleSeeder extends Seeder
{
    public function run(): void
    {
        $sla = ['KRITIS' => [7, '≤ 7 hari, kontak personal'], 'TINGGI' => [14, '≤ 14 hari, kampanye terpersonalisasi'],
            'SEDANG' => [30, '≤ 30 hari, kampanye otomatis'], 'RUTIN' => [null, 'program reguler']];
        $grid = [
            'TINGGI' => ['RENDAH' => 'RUTIN', 'SEDANG' => 'TINGGI', 'TINGGI' => 'KRITIS'],
            'SEDANG' => ['RENDAH' => 'RUTIN', 'SEDANG' => 'SEDANG', 'TINGGI' => 'TINGGI'],
            'RENDAH' => ['RENDAH' => 'RUTIN', 'SEDANG' => 'RUTIN', 'TINGGI' => 'SEDANG'],
        ];
        DB::table('ml_priority_rules')->delete();
        foreach ($grid as $value => $row) {
            foreach ($row as $risk => $urgency) {
                DB::table('ml_priority_rules')->insert(['value_tier' => $value, 'risk_level' => $risk, 'urgency' => $urgency,
                    'sla_days' => $sla[$urgency][0], 'sla_label' => $sla[$urgency][1]]);
            }
        }
    }
}
