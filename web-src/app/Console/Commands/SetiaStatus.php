<?php

namespace App\Console\Commands;

use App\Models\MlModelVersion;
use App\Services\MlClient;
use App\Support\Setia;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetiaStatus extends Command
{
    protected $signature = 'setia:status';

    protected $description = 'Ringkasan kesiapan demo: ML service, model, data, tanggal acuan';

    public function handle(MlClient $ml): int
    {
        $h = $ml->health(true);
        $active = MlModelVersion::where('status', 'active')->first();
        $this->table(['Cek', 'Hasil'], [
            ['ML service', $h ? "online · model {$h['model_version']} · tanggal acuan {$h['reference_date']}" : 'OFFLINE'],
            ['Model aktif di DB', $active?->version ?? 'belum ada (jalankan setia:sync)'],
            ['Tanggal acuan web', Setia::date(Setia::today()).' (mode '.config('setia.date_mode').')'],
            ['Pelanggan', number_format(DB::table('customers')->count(), 0, ',', '.')],
            ['Item invoice', number_format(DB::table('invoice_items')->count(), 0, ',', '.')],
            ['Profil ML', number_format(DB::table('customer_ml_profiles')->count(), 0, ',', '.')],
            ['Urgensi', DB::table('customer_ml_profiles')->selectRaw('urgency, count(*) n')->groupBy('urgency')->pluck('n', 'urgency')->map(fn ($n, $u) => "{$u} {$n}")->implode(' · ')],
        ]);

        return $h ? self::SUCCESS : self::FAILURE;
    }
}
