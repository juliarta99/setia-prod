<?php

namespace App\Console\Commands;

use App\Support\Setia;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Impor 01_transaksi_clean.csv (hasil notebook Data Preparation) ke tabel transaksi. */
class ImportTransactions extends Command
{
    protected $signature = 'setia:import {path : path ke 01_transaksi_clean.csv} {--fresh : kosongkan tabel transaksi & hasil ML dulu}';

    protected $description = 'Impor transaksi bersih ke database (± 30–60 detik untuk data penuh)';

    private const BATCH = 2000;

    public function handle(): int
    {
        $path = $this->argument('path');
        if (! is_readable($path)) {
            $this->error("File tidak bisa dibaca: {$path}");

            return self::FAILURE;
        }
        if (DB::table('invoices')->exists() && ! $this->option('fresh')) {
            $this->error('Tabel invoices sudah berisi data. Jalankan dengan --fresh untuk mengosongkan dulu.');

            return self::FAILURE;
        }
        DB::disableQueryLog();
        $t0 = microtime(true);
        if ($this->option('fresh')) {
            $this->truncateAll();
        }

        // Lintasan 1: kumpulkan pelanggan, produk, dan invoice (kecil) -------------------
        $this->info('Membaca berkas (lintasan 1/2)…');
        [$h, $col] = $this->open($path);
        $customers = $products = $invoices = [];
        $rows = 0;
        while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
            $cid = $this->customerId($r[$col['Customer ID']] ?? '');
            if ($cid === null) {
                continue;
            }
            $rows++;
            $inv = trim($r[$col['Invoice']]);
            $country = $r[$col['Country']] ?? null;
            $customers[$cid] = $country;
            $code = trim($r[$col['StockCode']]);
            $products[$code] = [trim($r[$col['Description']] ?? ''), (float) $r[$col['Price']]];
            if (! isset($invoices[$inv])) {
                $invoices[$inv] = [$cid, $r[$col['InvoiceDate']], $country, $this->bool($r[$col['IsCancelled']] ?? '') || str_starts_with($inv, 'C')];
            }
        }
        fclose($h);

        $now = now()->toDateTimeString();
        $this->insertChunks('customers', array_map(fn ($cid, $country) => ['id' => $cid, 'country' => $country, 'created_at' => $now, 'updated_at' => $now],
            array_keys($customers), $customers));
        $this->insertChunks('products', array_map(fn ($code, $p) => ['stock_code' => mb_substr((string) $code, 0, 20), 'description' => mb_substr($p[0], 0, 255),
            'unit_price' => $p[1], 'is_active' => true, 'created_at' => $now, 'updated_at' => $now], array_keys($products), $products));
        $this->insertChunks('invoices', array_map(fn ($no, $v) => ['invoice_no' => (string) $no, 'customer_id' => $v[0], 'invoice_date' => $v[1],
            'country' => $v[2], 'is_cancelled' => $v[3], 'source' => 'dataset', 'created_at' => $now, 'updated_at' => $now], array_keys($invoices), $invoices));
        $invoiceId = DB::table('invoices')->pluck('id', 'invoice_no')->all();
        $productId = DB::table('products')->pluck('id', 'stock_code')->all();
        unset($customers, $products, $invoices);

        // Lintasan 2: baris item, dimasukkan bertahap ----------------------------------
        $this->info('Memasukkan item invoice (lintasan 2/2)…');
        $bar = $this->output->createProgressBar($rows);
        [$h, $col] = $this->open($path);
        $batch = [];
        while (($r = fgetcsv($h, 0, ',', '"', '')) !== false) {
            if ($this->customerId($r[$col['Customer ID']] ?? '') === null) {
                continue;
            }
            $code = trim($r[$col['StockCode']]);
            $qty = (int) round((float) $r[$col['Quantity']]);
            $price = (float) $r[$col['Price']];
            $total = isset($col['TotalPrice']) ? (float) $r[$col['TotalPrice']] : $qty * $price;
            $batch[] = ['invoice_id' => $invoiceId[trim($r[$col['Invoice']])], 'product_id' => $productId[mb_substr($code, 0, 20)] ?? null,
                'stock_code' => mb_substr($code, 0, 20), 'description' => mb_substr(trim($r[$col['Description']] ?? ''), 0, 255),
                'quantity' => $qty, 'unit_price' => $price, 'line_total' => round($total, 2)];
            if (count($batch) >= self::BATCH) {
                DB::table('invoice_items')->insert($batch);
                $bar->advance(count($batch));
                $batch = [];
            }
        }
        if ($batch) {
            DB::table('invoice_items')->insert($batch);
            $bar->advance(count($batch));
        }
        fclose($h);
        $bar->finish();
        $this->newLine(2);
        Setia::forgetToday();

        $this->table(['Tabel', 'Baris'], collect(['customers', 'products', 'invoices', 'invoice_items'])
            ->map(fn ($t) => [$t, number_format(DB::table($t)->count(), 0, ',', '.')])->all());
        $this->info(sprintf('Selesai dalam %.0f detik. Lanjutkan: php artisan setia:sync && php artisan setia:score-all', microtime(true) - $t0));

        return self::SUCCESS;
    }

    private function open(string $path): array
    {
        $h = fopen($path, 'r');
        $header = array_map(fn ($x) => trim($x, "\xEF\xBB\xBF \t"), fgetcsv($h, 0, ',', '"', ''));
        $col = array_flip($header);
        foreach (['Invoice', 'StockCode', 'Description', 'Quantity', 'InvoiceDate', 'Price', 'Customer ID', 'Country'] as $need) {
            if (! isset($col[$need])) {
                throw new \RuntimeException("Kolom '{$need}' tidak ada di CSV. Kolom yang ada: ".implode(', ', $header));
            }
        }

        return [$h, $col];
    }

    private function customerId(string $v): ?int
    {
        $v = trim($v);

        return ($v === '' || strtolower($v) === 'nan') ? null : (int) round((float) $v);
    }

    private function bool(string $v): bool
    {
        return in_array(strtolower(trim($v)), ['true', '1', 'yes'], true);
    }

    private function insertChunks(string $table, array $rows): void
    {
        foreach (array_chunk($rows, self::BATCH) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    private function truncateAll(): void
    {
        DB::statement('SET FOREIGN_KEY_CHECKS=0');
        foreach (['invoice_items', 'invoices', 'products', 'retention_actions', 'customer_ml_profiles', 'ml_prediction_logs', 'customers'] as $t) {
            DB::table($t)->truncate();
        }
        DB::statement('SET FOREIGN_KEY_CHECKS=1');
    }
}
