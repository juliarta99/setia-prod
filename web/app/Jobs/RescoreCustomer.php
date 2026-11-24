<?php

namespace App\Jobs;

use App\Services\MlClient;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;

/** Cadangan bila rescore langsung gagal (ML service mati): dicoba ulang oleh queue worker. */
class RescoreCustomer implements ShouldQueue
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 30, 60, 120];

    public function __construct(public int $customerId, public ?int $invoiceId = null) {}

    public function handle(MlClient $ml): void
    {
        if (! $ml->scoreCustomer($this->customerId, 'invoice', $this->invoiceId)) {
            throw new RuntimeException("Rescore pelanggan {$this->customerId} gagal, ML service tidak merespons");
        }
    }
}
