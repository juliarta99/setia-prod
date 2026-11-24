@extends('layouts.app')
@section('title', 'Segmen')
@php use App\Support\Setia; $loyal = $live['LOYAL'] ?? null; @endphp
@section('content')
<div class="page-head">
    <div><h1>Segmen pelanggan</h1>
        <p class="lead">5 segmen K-Means dari 6 fitur perilaku. LOYAL <b>{{ Setia::pct(($loyal->n ?? 0) / $total) }}</b> pelanggan menyumbang <b>{{ Setia::pct(($loyal->rev ?? 0) / $revenue) }}</b> pendapatan.</p></div>
</div>

<div class="panel">
    <div class="panel-head"><h2>Porsi pelanggan vs porsi pendapatan</h2></div>
    <div class="panel-body"><div class="chart-box" style="height:240px"><canvas id="share"></canvas></div></div>
    <div class="panel-foot caption">Data: tabel keputusan terkini ({{ Setia::num($total) }} pelanggan). Segmen tanpa pelanggan tidak ditampilkan.</div>
</div>

<div class="section panel">
    <div class="panel-head"><h2>Profil median setiap segmen</h2><span class="caption">median saat model dilatih</span></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Segmen</th><th>Ciri</th><th class="num">Terakhir belanja</th><th class="num">Invoice</th><th class="num">Total belanja</th><th class="num">Umur pelanggan</th><th class="num">Pelanggan</th><th class="num">Rata-rata prediksi churn</th></tr></thead>
        <tbody>@foreach ($segments as $s)
            @php $m = $s->median_profile ?? []; $l = $live[$s->code] ?? null; @endphp
            <tr class="link" data-href="{{ route('pelanggan.index', ['segmen' => $s->code]) }}">
                <td>@include('partials.segment-tag', ['code' => $s->code])<br><span class="caption">{{ $s->name }}</span></td>
                <td style="max-width:340px">{{ $s->description }}</td>
                <td class="num">{{ Setia::num($m['Recency'] ?? null) }} hari</td>
                <td class="num">{{ Setia::num($m['Frequency'] ?? null) }}</td>
                <td class="num">{{ Setia::money($m['Monetary'] ?? null) }}</td>
                <td class="num">{{ Setia::num($m['CustomerAge'] ?? null) }} hari</td>
                <td class="num">{{ Setia::num($l->n ?? 0) }}</td>
                <td class="num">{{ $l ? Setia::pct($l->p) : '–' }}</td>
            </tr>
        @endforeach</tbody>
    </table></div>
    <div class="panel-foot caption">BARU dan HILANG sama-sama sekali belanja; CustomerAge memisahkan yang baru datang dari yang sudah lama pergi.</div>
</div>

<div class="grid section">
    <div class="panel">
        <div class="panel-head"><h2>Satu segmen, risiko churn berbeda</h2></div>
        <div class="table-wrap"><table class="table compact">
            <thead><tr><th>Segmen</th><th class="num">Risiko RENDAH</th><th class="num">SEDANG</th><th class="num">TINGGI</th></tr></thead>
            <tbody>@foreach ($segments as $s)
                <tr><td>@include('partials.segment-tag', ['code' => $s->code])</td>
                    @foreach (['RENDAH', 'SEDANG', 'TINGGI'] as $rk)
                        <td class="num"><a href="{{ route('pelanggan.index', ['segmen' => $s->code, 'risiko' => $rk]) }}">{{ Setia::num($riskMap[$s->code][$rk] ?? 0) }}</a></td>
                    @endforeach</tr>
            @endforeach</tbody>
        </table></div>
        <div class="panel-foot caption">Segmen menggambarkan riwayat; model churn membaca tanda perubahan. Pelanggan LOYAL berisiko TINGGI adalah kasus “loyal tapi sedang pergi”.</div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Sebaran segmen ke sel matriks</h2><span class="caption">% per baris</span></div>
        <div class="table-wrap"><table class="table compact">
            <thead><tr><th>Segmen</th>@foreach ($rfm as $c)<th class="num" title="{{ $c->name_en }}">{{ $c->name_id }}</th>@endforeach</tr></thead>
            <tbody>@foreach ($segments as $s)
                @php $row = $cross[$s->code] ?? []; $sum = max(1, array_sum($row)); @endphp
                <tr><td>{{ $s->code }}</td>@foreach ($rfm as $c)
                    @php $v = ($row[$c->code] ?? 0) / $sum; @endphp
                    <td class="num" style="{{ $v >= .25 ? 'font-weight:600;color:var(--ink-900)' : ($v < .02 ? 'color:var(--ink-300)' : '') }}">{{ round($v * 100) }}</td>
                @endforeach</tr>
            @endforeach</tbody>
        </table></div>
        <div class="panel-foot caption">Karena satu segmen tersebar ke beberapa sel, strategi ditentukan per pelanggan oleh matriks, bukan per segmen.</div>
    </div>
</div>
@endsection
@push('scripts')
<script src="/vendor/chart.umd.min.js"></script>
@php
    $shareData = $segments->filter(fn ($s) => isset($live[$s->code]))->values()->map(fn ($s) => [
        'code' => $s->code,
        'color' => Setia::SEGMENT_HEX[$s->code] ?? '#98A2B3',
        'cust' => $total > 0 ? round($live[$s->code]->n / $total * 100, 1) : 0,
        'rev' => $revenue > 0 ? round($live[$s->code]->rev / $revenue * 100, 1) : 0,
    ]);
@endphp
<script>
setiaShareChart('share', {!! json_encode($shareData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!});
</script>
@endpush
