@extends('layouts.app')
@section('title', 'Ringkasan')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div>
        <h1>Ringkasan</h1>
        <p class="lead">
            @if ($kpi['total'])
                <b class="krit">{{ Setia::num($kpi['kritis']) }} pelanggan KRITIS</b> dan <b>{{ Setia::num($kpi['tinggi']) }} TINGGI</b> perlu ditangani.
                Nilai yang terancam hilang dari kedua kelompok ini {{ Setia::money($kpi['loss']) }}.
            @else
                Belum ada hasil prediksi. Jalankan <code>php artisan setia:score-all</code> atau tombol di menu Model.
            @endif
        </p>
    </div>
    <a class="btn btn-primary" href="{{ route('prioritas.index') }}">Buka antrean prioritas</a>
</div>

<div class="kpi-strip">
    <div class="kpi"><span class="label">Pelanggan dianalisis</span><div class="v">{{ Setia::num($kpi['total']) }}</div><span class="caption">dihitung {{ Setia::date($lastScore, 'd M Y H:i') }}</span></div>
    <div class="kpi"><span class="label">Urgensi KRITIS</span><a class="v krit" href="{{ route('prioritas.index', ['urgensi' => 'KRITIS']) }}">{{ Setia::num($kpi['kritis']) }}</a><span class="caption">nilai tinggi × risiko tinggi · ≤ 7 hari</span></div>
    <div class="kpi"><span class="label">Urgensi TINGGI</span><a class="v" href="{{ route('prioritas.index', ['urgensi' => 'TINGGI']) }}">{{ Setia::num($kpi['tinggi']) }}</a><span class="caption">≤ 14 hari, kampanye terpersonalisasi</span></div>
    <div class="kpi"><span class="label">Kerugian yang diharapkan</span><div class="v">{{ Setia::money($kpi['loss']) }}</div><span class="caption">Σ peluang churn × total belanja (KRITIS + TINGGI)</span></div>
</div>

<div class="section panel">
    <div class="panel-head"><h2>Antrean teratas</h2><a href="{{ route('prioritas.index') }}">Lihat semua</a></div>
    @include('pages._queue-table', ['rows' => $queue, 'compact' => true])
</div>

<div class="grid g-3-2 section">
<div class="panel">
    <div class="panel-head"><h2>Posisi pelanggan di Matriks RFM</h2></div>
    <div class="panel-body">@include('partials.rfm-matrix', ['counts' => $counts])</div>
</div>

<div class="panel">
    <div class="panel-head">
        @php $loyal = $segments->firstWhere('code', 'LOYAL'); $tot = max(1, $segments->sum('customer_count')); @endphp
        <h2>LOYAL {{ Setia::pct(($loyal->customer_count ?? 0) / $tot) }} pelanggan, {{ Setia::pct($loyal->revenue_share ?? 0) }} pendapatan</h2>
        <a href="{{ route('segmen.index') }}">Detail segmen</a>
    </div>
    <div class="panel-body">
        @foreach ($segments as $s)
            <div class="hbar"><span>@include('partials.segment-tag', ['code' => $s->code, 'name' => $s->name])</span>
                <span class="t"><span class="f" style="display:block;width:{{ round(($s->revenue_share ?? 0) * 100, 1) }}%;background:{{ Setia::SEGMENT_HEX[$s->code] ?? '#98A2B3' }}"></span></span>
                <span class="num">{{ Setia::pct($s->revenue_share ?? 0) }}</span></div>
        @endforeach
        <p class="caption" style="margin-top:8px">Porsi pendapatan per segmen K-Means. Jumlah pelanggan: @foreach ($segments as $s){{ $s->code }} {{ Setia::num($s->customer_count) }}@if (! $loop->last) · @endif @endforeach</p>
    </div>
</div>
</div>
@endsection
