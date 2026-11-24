<?php

namespace App\Console\Commands;

use App\Services\MlClient;

class SetiaScoreAll extends MlCommand
{
    protected $signature = 'setia:score-all';

    protected $description = 'Hitung ulang fitur & keputusan semua pelanggan (± 15 detik)';

    public function handle(MlClient $ml): int
    {
        return $this->runJob($ml, 'score-all');
    }
}
