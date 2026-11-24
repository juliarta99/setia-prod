<?php

namespace App\Console\Commands;

use App\Services\MlClient;
use App\Support\Setia;
use Illuminate\Support\Facades\DB;

class SetiaResetDemo extends MlCommand
{
    protected $signature = 'setia:reset-demo {--force}';

    protected $description = 'Hapus invoice buatan web, log, dan tindakan; hitung ulang semua pelanggan (kondisi bersih sebelum demo)';

    public function handle(MlClient $ml): int
    {
        if (! $this->option('force') && ! $this->confirm('Hapus semua invoice web, log prediksi, dan catatan tindakan?', true)) {
            return self::SUCCESS;
        }
        $n = DB::table('invoices')->where('source', 'web')->count();
        DB::table('invoices')->where('source', 'web')->delete();               // item ikut terhapus (cascade)
        DB::table('customers')->whereNotExists(fn ($q) => $q->from('invoices')->whereColumn('invoices.customer_id', 'customers.id'))->delete();
        DB::table('retention_actions')->delete();
        DB::table('ml_prediction_logs')->delete();
        DB::table('customer_ml_profiles')->delete();
        Setia::forgetToday();
        $this->info("{$n} invoice web dihapus.");

        return $this->runJob($ml, 'score-all');
    }
}
