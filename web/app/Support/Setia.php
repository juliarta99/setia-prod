<?php

namespace App\Support;

use App\Models\Invoice;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/** Format tampilan & label (DESIGN_SYSTEM §3, §8). Blade tidak boleh memformat angka sendiri. */
class Setia
{
    public const URGENCIES = ['KRITIS', 'TINGGI', 'SEDANG', 'RUTIN'];

    public const RISKS = ['TINGGI', 'SEDANG', 'RENDAH'];

    public const SEGMENTS = ['LOYAL', 'POTENSIAL', 'BARU', 'BERISIKO', 'HILANG'];

    public const SEGMENT_COLORS = ['LOYAL' => 'var(--seg-loyal)', 'POTENSIAL' => 'var(--seg-potensial)',
        'BARU' => 'var(--seg-baru)', 'BERISIKO' => 'var(--seg-berisiko)', 'HILANG' => 'var(--seg-hilang)'];

    public const SEGMENT_HEX = ['LOYAL' => '#2350BD', 'POTENSIAL' => '#7FA0E8', 'BARU' => '#0E7C86', 'BERISIKO' => '#C26A12', 'HILANG' => '#98A2B3'];

    public const GROUP_LABELS = ['pertahankan' => 'Pertahankan', 'kembangkan' => 'Kembangkan', 'ingatkan' => 'Ingatkan',
        'selamatkan' => 'Selamatkan', 'bangunkan' => 'Bangunkan (biaya rendah)'];

    /** "Hari ini" versi aplikasi (tanggal acuan Recency). */
    public static function today(): Carbon
    {
        if (config('setia.date_mode') === 'realtime') {
            return now()->startOfDay();
        }
        $last = Cache::remember('setia.last_invoice_date', 300, fn () => Invoice::max('invoice_date'));

        return $last ? Carbon::parse($last)->addDay()->startOfDay() : now()->startOfDay();
    }

    /** Tanggal untuk invoice baru dari web (mode dataset: = invoice terakhir, agar tanggal acuan tetap). */
    public static function newInvoiceDate(): Carbon
    {
        if (config('setia.date_mode') === 'realtime') {
            return now();
        }
        $last = Invoice::max('invoice_date');

        return $last ? Carbon::parse($last) : now();
    }

    public static function forgetToday(): void
    {
        Cache::forget('setia.last_invoice_date');
    }

    public static function num($v, int $dec = 0): string
    {
        return $v === null ? '–' : number_format((float) $v, $dec, ',', '.');
    }

    public static function money($v, int $dec = 0): string
    {
        return $v === null ? '–' : config('setia.currency').' '.number_format((float) $v, $dec, ',', '.');
    }

    public static function pct($v, int $dec = 0): string
    {
        return $v === null ? '–' : number_format((float) $v * 100, $dec, ',', '.').' %';
    }

    public static function date($v, string $fmt = 'd M Y'): string
    {
        return $v ? Carbon::parse($v)->locale('id')->translatedFormat($fmt) : '–';
    }

    public static function urgencyClass(?string $u): string
    {
        return 'badge badge-'.strtolower($u ?? 'none');
    }

    public static function riskClass(?string $r): string
    {
        return 'badge badge-risk-'.strtolower($r ?? 'none');
    }

    public static function valueLabel(?string $tier): string
    {
        return ['TINGGI' => 'Nilai TINGGI (FM 4–5)', 'SEDANG' => 'Nilai SEDANG (FM 3)', 'RENDAH' => 'Nilai RENDAH (FM 1–2)'][$tier] ?? '–';
    }

    /** Peta 25 sel "r,fm" => MlRfmSegment, dibangun dari rentang di ml_rfm_segments. */
    public static function rfmCells(): array
    {
        static $map = null;
        if ($map === null) {
            $map = [];
            foreach (\App\Models\MlRfmSegment::orderBy('sort_order')->get() as $s) {
                for ($r = $s->r_min; $r <= $s->r_max; $r++) {
                    for ($fm = $s->fm_min; $fm <= $s->fm_max; $fm++) {
                        $map["{$r},{$fm}"] = $s;
                    }
                }
            }
        }

        return $map;
    }

    /** "± 16 hari" ritme belanja; null bila baru sekali belanja. */
    public static function rhythm($profile): ?float
    {
        if (! $profile || $profile->frequency <= 1) {
            return null;
        }

        return $profile->tenure_days / max($profile->frequency - 1, 1);
    }
}
