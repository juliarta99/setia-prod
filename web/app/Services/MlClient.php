<?php

namespace App\Services;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/** HTTP client ke ML service (CLAUDE.md §5). Semua logika ML ada di sana; kelas ini hanya meneruskan. */
class MlClient
{
    private function http(?int $timeout = null): PendingRequest
    {
        return Http::baseUrl(rtrim(config('setia.ml.url'), '/'))
            ->withToken(config('setia.ml.token'))
            ->acceptJson()
            ->timeout($timeout ?? config('setia.ml.timeout'));
    }

    /** Status singkat untuk topbar; di-cache 20 detik agar halaman tetap cepat. */
    public function health(bool $fresh = false): ?array
    {
        if ($fresh) {
            Cache::forget('setia.ml_health');
        }

        return Cache::remember('setia.ml_health', 20, function () {
            try {
                $r = Http::baseUrl(rtrim(config('setia.ml.url'), '/'))->timeout(2)->get('/health');

                return $r->ok() ? $r->json() : null;
            } catch (Throwable) {
                return null;
            }
        });
    }

    public function online(): bool
    {
        return (bool) ($this->health()['model_version'] ?? false);
    }

    public function model(): ?array
    {
        return Cache::remember('setia.ml_model', 60, fn () => $this->get('/model'));
    }

    public function predict(array $features): ?array
    {
        return $this->post('/predict', $features);
    }

    public function scoreCustomer(int $customerId, string $trigger = 'manual', ?int $invoiceId = null): ?array
    {
        $q = http_build_query(array_filter(['trigger' => $trigger, 'invoice_id' => $invoiceId]));

        return $this->post("/score/customer/{$customerId}?{$q}", []);
    }

    public function recommend(array $items, int $topN = 5): ?array
    {
        return $this->post('/recommend', ['items' => array_values($items), 'top_n' => $topN], 5);
    }

    public function job(string $name, array $body = []): ?array
    {
        return $this->post('/jobs/'.$name, $body, 120);
    }

    private function get(string $path): ?array
    {
        try {
            $r = $this->http()->get($path);

            return $r->successful() ? $r->json() : null;
        } catch (Throwable) {
            return null;
        }
    }

    private function post(string $path, array $body, ?int $timeout = null): ?array
    {
        try {
            $r = $this->http($timeout)->post($path, $body);
            if ($r->successful()) {
                return $r->json();
            }
            if ($r->status() === 422) {
                return ['error' => 'validation', 'detail' => $r->json('detail')];
            }

            return null;
        } catch (Throwable) {
            return null;
        }
    }
}
