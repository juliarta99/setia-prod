<?php

namespace App\Console\Commands;

use App\Services\MlClient;

class SetiaSync extends MlCommand
{
    protected $signature = 'setia:sync';

    protected $description = 'Muat ulang model aktif di ML service dan salin katalognya (segmen, matriks RFM, prioritas, rules) ke DB';

    public function handle(MlClient $ml): int
    {
        return $this->runJob($ml, 'sync');
    }
}
