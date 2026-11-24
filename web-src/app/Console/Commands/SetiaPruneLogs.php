<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SetiaPruneLogs extends Command
{
    protected $signature = 'setia:prune-logs';

    protected $description = 'Hapus log prediksi yang lebih lama dari setia.log_retention_days';

    public function handle(): int
    {
        $n = DB::table('ml_prediction_logs')->where('created_at', '<', now()->subDays(config('setia.log_retention_days')))->delete();
        $this->info("{$n} log dihapus.");

        return self::SUCCESS;
    }
}
