@extends('layouts.app')
@section('title', 'Pelanggan #'.$customer->id)
@php use App\Support\Setia; use App\Models\RetentionAction; @endphp
@section('content')
<div class="breadcrumb"><a href="{{ route('pelanggan.index') }}">Pelanggan</a> / #{{ $customer->id }}</div>
<div class="page-head">
    <div>
        <h1>Pelanggan #{{ $customer->id }}</h1>
        <p class="lead">
            {{ $customer->country ?? '–' }}
            @if ($p) · pelanggan sejak {{ Setia::num($p->customer_age) }} hari · terakhir belanja {{ Setia::date($p->last_invoice_at) }} ({{ Setia::num($p->recency) }} hari sebelum tanggal acuan)@endif
        </p>
    </div>
    <div class="row">
        <form method="POST" action="{{ route('pelanggan.rescore', $customer) }}">@csrf<button class="btn btn-secondary">Hitung ulang prediksi</button></form>
        <a class="btn btn-primary" href="{{ route('invoice.create', ['pelanggan' => $customer->id]) }}">Buat invoice untuk pelanggan ini</a>
    </div>
</div>

@if (! $p)
    <div class="panel"><div class="empty"><b>Belum ada keputusan untuk pelanggan ini.</b>Pelanggan belum punya pembelian yang valid, atau scoring belum dijalankan. Klik “Hitung ulang prediksi”.</div></div>
@else
    @include('partials.decision-panel', ['p' => $p, 'recs' => $recs, 'sla' => $sla[$p->urgency] ?? ''])

    <div class="grid g-3-2" style="margin-top:16px">
        @include('partials.why', ['p' => $p])
        <div class="panel"><div class="panel-body row" style="align-items:flex-start;gap:20px;flex-wrap:nowrap">
            @include('partials.rfm-mini', ['p' => $p, 'prev' => $prev])
            <div class="stack" style="gap:6px">
                <span class="label">Posisi di Matriks RFM</span>
                <span>R = {{ $p->r_score }}, FM = {{ $p->fm_score }} → <b class="strong">{{ $p->rfm?->name_id }}</b></span>
                @if ($prev)
                    <span class="caption">Sebelumnya (garis putus): {{ $rfmNames[$prev['code']] ?? $prev['code'] }}, R = {{ $prev['r'] }}, FM = {{ $prev['fm'] }} · {{ Setia::date($prev['at'], 'd M H:i') }}</span>
                @else
                    <span class="caption">Belum pernah berpindah sel sejak dicatat.</span>
                @endif
            </div>
        </div></div>
    </div>

    @php $recentSet = array_flip($recent); @endphp
    <div class="grid g-2 section">
        <div class="panel">
            <div class="panel-head"><h2>Produk yang paling sering ia beli</h2><span class="caption">{{ $topProducts->count() }} teratas dari {{ Setia::num($p->unique_products) }} produk</span></div>
            @if ($topProducts->isNotEmpty())
                <table class="table compact">
                    <thead><tr><th>Produk</th><th class="num">Invoice</th><th class="num">Kuantitas</th><th class="num">Total</th></tr></thead>
                    <tbody>@foreach ($topProducts as $tp)
                        <tr><td>{{ ucfirst(strtolower($tp->description)) }} 
                            {{-- @if (isset($recentSet[$tp->description]))<span class="badge badge-info">dasar rekomendasi</span>@endif --}}
                                <br><span class="caption">terakhir {{ Setia::date($tp->last_at) }}</span></td>
                            <td class="num">{{ Setia::num($tp->invoice_count) }}</td>
                            <td class="num">{{ Setia::num($tp->quantity) }}</td>
                            <td class="num">{{ Setia::money($tp->total) }}</td></tr>
                    @endforeach</tbody>
                </table>
                {{-- <div class="panel-foot caption">“Dasar rekomendasi” = termasuk 10 produk terakhir yang ia beli, yaitu keranjang yang dicocokkan ke association rules.</div> --}}
            @else
                <div class="empty"><b>Belum ada pembelian yang valid.</b>Semua invoice pelanggan ini batal.</div>
            @endif
        </div>
        <div class="panel">
            <div class="panel-head"><h2>Rekomendasi dan rule pemicunya</h2>@if (($recs['source'] ?? '') === 'db')<span class="badge badge-none">cadangan DB (ML service offline)</span>@endif</div>
            @if (! empty($recs['items']))
                <table class="table compact">
                    <thead><tr><th>Produk ditawarkan</th><th>Karena membeli</th><th class="num">Confidence</th><th class="num">Lift</th></tr></thead>
                    <tbody>@foreach ($recs['items'] as $r)
                        <tr><td class="strong">{{ ucfirst(strtolower($r['product'])) }}</td>
                            <td>@if ($r['source'] === 'association_rule'){{ implode(' + ', array_map(fn ($a) => ucfirst(strtolower($a)), $r['because_of'])) }}@else<span class="muted">produk terlaris (tidak ada rule yang cocok)</span>@endif</td>
                            <td class="num">{{ $r['confidence'] !== null ? Setia::pct($r['confidence']) : '–' }}</td>
                            <td class="num">{{ $r['lift'] !== null ? Setia::num($r['lift'], 1).'×' : '–' }}</td></tr>
                    @endforeach</tbody>
                </table>
                <div class="panel-foot caption">Bandingkan dengan produk di kiri: rekomendasi yang cocok biasanya sejenis atau pelengkap produk yang sering ia beli.</div>
            @else
                <div class="empty"><b>Belum ada rekomendasi.</b>Tidak ada produk terakhir untuk dicocokkan ke association rules.</div>
            @endif
        </div>
    </div>

    <div class="grid g-2 section">
        <div class="panel">
            <div class="panel-head"><h2>Profil perilaku</h2><span class="caption">tanggal acuan {{ Setia::date($p->reference_date) }}</span></div>
            <div class="panel-body">
                <dl class="dl">
                    <dt>Jumlah invoice (Frequency)</dt><dd>{{ Setia::num($p->frequency) }} <span class="muted">· skor F {{ $p->f_score }}</span></dd>
                    <dt>Total belanja (Monetary)</dt><dd>{{ Setia::money($p->monetary) }} <span class="muted">· skor M {{ $p->m_score }}</span></dd>
                    <dt>Terakhir belanja (Recency)</dt><dd>{{ Setia::num($p->recency) }} hari <span class="muted">· skor R {{ $p->r_score }}</span></dd>
                    <dt>Ritme belanja biasanya</dt><dd>@if ($rh = Setia::rhythm($p)) ± {{ Setia::num($rh) }} hari @else baru sekali belanja @endif</dd>
                    <dt>Diam dibanding ritme (RecencyRatio)</dt><dd>{{ Setia::num($p->recency_ratio, 1) }}×</dd>
                    <dt>Umur pelanggan (CustomerAge)</dt><dd>{{ Setia::num($p->customer_age) }} hari</dd>
                    <dt>Produk berbeda</dt><dd>{{ Setia::num($p->unique_products) }}</dd>
                    <dt>Rata-rata nilai per baris</dt><dd>{{ Setia::money($p->avg_basket_value, 2) }}</dd>
                    <dt>Rasio pembatalan</dt><dd>{{ Setia::pct($p->return_rate) }}</dd>
                </dl>
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><h2>Riwayat peluang churn</h2><span class="caption">{{ $logs->count() }} perhitungan terakhir</span></div>
            <div class="panel-body">
                @if ($logs->count() > 1)
                    <div class="chart-box" style="height:200px"><canvas id="hist"></canvas></div>
                @endif
                <div class="table-wrap" style="margin-top:8px"><table class="table compact">
                    <thead><tr><th>Waktu</th><th>Pemicu</th><th>Risiko</th><th>Sel</th><th>Urgensi</th></tr></thead>
                    <tbody>@foreach ($logs->take(5) as $l)
                        <tr><td>{{ Setia::date($l->created_at, 'd M') }}<br><span class="caption">{{ Setia::date($l->created_at, 'H:i') }}</span></td>
                            <td>{{ ['nightly' => 'terjadwal', 'invoice' => 'invoice baru', 'manual' => 'manual', 'retrain' => 'retrain', 'import' => 'impor'][$l->triggered_by] ?? $l->triggered_by }}</td>
                            <td>@include('partials.badge-risk', ['level' => $l->risk_level, 'p' => $l->churn_probability])</td>
                            <td>{{ $rfmNames[$l->rfm_segment_code] ?? '–' }}</td>
                            <td>@include('partials.badge-urgency', ['u' => $l->urgency])</td></tr>
                    @endforeach</tbody>
                </table></div>
            </div>
        </div>
    </div>

    <div class="grid g-2 section">
        <div class="panel">
            <div class="panel-head"><h2>Tindak lanjut</h2>
                @if ($actions->isEmpty())<span class="caption">belum ada catatan</span>@endif</div>
            <div class="panel-body">
                <form method="POST" action="{{ route('tindakan.store', $customer) }}" class="filters">
                    @csrf
                    <div class="field"><label>Kanal</label><select class="input" name="channel">
                        @foreach (RetentionAction::CHANNELS as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select></div>
                    <div class="field"><label>Status</label><select class="input" name="status">
                        @foreach (RetentionAction::STATUSES as $k => $v)<option value="{{ $k }}" @selected($k === 'dihubungi')>{{ $v }}</option>@endforeach</select></div>
                    <div class="field" style="flex:1;min-width:180px"><label>Catatan</label><input class="input" name="note" placeholder="mis. ditawari layanan VIP lewat telepon"></div>
                    <button class="btn btn-secondary">Catat tindakan</button>
                </form>
                @foreach ($actions as $a)
                    <div class="cart-item"><span><b class="strong">{{ RetentionAction::STATUSES[$a->status] }}</b> · {{ RetentionAction::CHANNELS[$a->channel] }} @if ($a->note)· {{ $a->note }}@endif</span>
                        <span class="caption nowrap">{{ $a->user?->name }} · {{ Setia::date($a->created_at, 'd M H:i') }}</span></div>
                @endforeach
            </div>
        </div>
        <div class="panel">
            <div class="panel-head"><h2>Invoice terakhir</h2><a href="{{ route('invoice.index', ['q' => $customer->id]) }}">Semua invoice</a></div>
            <table class="table compact">
                <thead><tr><th>No</th><th>Tanggal</th><th class="num">Produk</th><th class="num">Total</th></tr></thead>
                <tbody>@foreach ($invoices as $inv)
                    <tr class="link" data-href="{{ route('invoice.show', $inv) }}">
                        <td>{{ $inv->invoice_no }} @if ($inv->source === 'web')<span class="badge badge-info">web</span>@endif @if ($inv->is_cancelled)<span class="badge badge-none">batal</span>@endif</td>
                        <td>{{ Setia::date($inv->invoice_date) }}</td>
                        <td class="num">{{ $inv->items_count }}</td><td class="num">{{ Setia::money($inv->items_sum_line_total) }}</td></tr>
                @endforeach</tbody>
            </table>
        </div>
    </div>
@endif
@endsection

@push('scripts')
@if ($p && $logs->count() > 1)
<script src="/vendor/chart.umd.min.js"></script>
@php
    $histData = $logs->reverse()->values()->map(fn ($l) => [
        't' => Setia::date($l->created_at, 'd M H:i'),
        'p' => round($l->churn_probability * 100, 1),
    ]);
@endphp
<script>
    setiaHistoryChart('hist', {!! json_encode($histData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!});
</script>
@endif
@endpush
