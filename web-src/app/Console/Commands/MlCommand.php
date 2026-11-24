<?php

namespace App\Console\Commands;

use App\Models\MlJobRun;
use App\Services\MlClient;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/** Dasar perintah yang menjalankan job di ML service lalu menunggu hasilnya di ml_job_runs. */
abstract class MlCommand extends Command
{
    protected function runJob(MlClient $ml, string $job, array $body = [], int $wait = 600): int
    {
        if (! $ml->health(true)) {
            $this->error('ML service tidak merespons di '.config('setia.ml.url').'. Jalankan: cd ml-service && uvicorn ml_service.api:app --port 8001');

            return self::FAILURE;
        }
        $lastId = (int) MlJobRun::where('job_name', $job)->max('id');
        $res = $ml->job($job, $body);
        if ($res === null) {
            $this->error("Job {$job} ditolak ML service.");

            return self::FAILURE;
        }
        if (! isset($res['queued'])) {          // job sinkron (mis. sync)
            $this->info(json_encode($res, JSON_UNESCAPED_UNICODE));
            Cache::forget('setia.ml_model');

            return self::SUCCESS;
        }
        $this->info("Job {$job} berjalan di ML service…");
        $start = time();
        while (time() - $start < $wait) {
            sleep(2);
            $run = MlJobRun::where('job_name', $job)->where('id', '>', $lastId)->orderByDesc('id')->first();
            if ($run && $run->status !== 'running') {
                Cache::forget('setia.ml_model');
                if ($run->status === 'success') {
                    $this->info("Selesai: {$run->rows_affected} baris. ".($run->message ?? ''));

                    return self::SUCCESS;
                }
                $this->error("Gagal: {$run->message}");

                return self::FAILURE;
            }
        }
        $this->warn('Masih berjalan; cek menu Model di web.');

        return self::SUCCESS;
    }
}
