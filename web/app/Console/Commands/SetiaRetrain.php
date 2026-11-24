<?php

namespace App\Console\Commands;

use App\Services\MlClient;

class SetiaRetrain extends MlCommand
{
    protected $signature = 'setia:retrain {--components=churn,segment,rules}';

    protected $description = 'Latih ulang model dengan quality gate (± 1 menit); komponen yang gagal gate tetap memakai model lama';

    public function handle(MlClient $ml): int
    {
        return $this->runJob($ml, 'retrain', ['components' => explode(',', $this->option('components'))], 900);
    }
}
