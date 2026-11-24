{{-- Toast perubahan prediksi setelah invoice/hitung ulang (DESIGN_SYSTEM §6.10). Data: session('rescore') --}}
@if ($rs = session('rescore'))
@php
    $names = \App\Models\MlRfmSegment::pluck('name_id', 'code');
    $b = $rs['before'] ?? null; $a = $rs['after'];
    $rows = [
        ['Risiko churn', $b ? $b['risk_level'].' '.\App\Support\Setia::pct($b['churn_probability']) : '–', $a['churn']['risk_level'].' '.\App\Support\Setia::pct($a['churn']['probability'])],
        ['Sel matriks', $b ? ($names[$b['rfm_segment_code']] ?? $b['rfm_segment_code']) : '–', $a['rfm']['name_id']],
        ['Urgensi', $b['urgency'] ?? '–', $a['priority']['urgency']],
        ['Segmen', $b['segment_code'] ?? '–', $a['segment']['code']],
    ];
@endphp
<div class="toast" id="toast" role="status">
    <button class="x" onclick="this.parentElement.remove()" aria-label="Tutup">×</button>
    <h3>Prediksi pelanggan #{{ $rs['customer_id'] }} diperbarui</h3>
    <div class="change">
        @foreach ($rows as [$label, $from, $to])
            <span class="muted">{{ $label }}</span>
            <span>@if ($from !== $to)<span class="muted">{{ $from }}</span><span class="arrow">→</span><b class="strong">{{ $to }}</b>@else<span>{{ $to }}</span> <span class="muted">(tetap)</span>@endif</span>
        @endforeach
    </div>
    <p class="caption" style="margin-top:10px">Dihitung ulang dari seluruh riwayat belanja · model {{ $rs['model_version'] }} · <a href="{{ route('pelanggan.show', $rs['customer_id']) }}">lihat detail</a></p>
    <div class="bar"></div>
</div>
@endif
