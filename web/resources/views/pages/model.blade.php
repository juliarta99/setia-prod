@extends('layouts.app')
@section('title', 'Model & evaluasi')
@php use App\Support\Setia; $m = $active?->metadata ?? []; @endphp
@section('content')
<div class="page-head">
    <div><h1>Model & evaluasi</h1>
        <p class="lead">@if ($active)Model aktif <b>{{ $active->version }}</b>, diaktifkan {{ Setia::date($active->activated_at, 'd M Y H:i') }}. Semua angka dari <code>metadata.json</code> model tersebut.@else Belum ada model terdaftar. Jalankan sinkronisasi.@endif</p></div>
    <div class="row">
        <form method="POST" action="{{ route('model.job', 'sync') }}">@csrf<button class="btn btn-secondary">Sinkronkan katalog</button></form>
        <form method="POST" action="{{ route('model.job', 'score-all') }}">@csrf<button class="btn btn-secondary">Hitung ulang semua pelanggan</button></form>
        <form method="POST" action="{{ route('model.job', 'retrain') }}" onsubmit="return confirm('Latih ulang model (± 1 menit)? Model baru hanya aktif bila lolos quality gate.')">@csrf<button class="btn btn-primary">Latih ulang</button></form>
    </div>
</div>
@if (! $health)<div class="alert alert-warn">ML service offline. Halaman lain tetap memakai hasil terakhir. Jalankan: <code>cd ml-service && uvicorn ml_service.api:app --port 8001</code></div>@endif

@if ($active)
<div class="kpi-strip">
    <div class="kpi"><span class="label">Churn · ROC-AUC data uji</span><div class="v">{{ Setia::num($active->churn_test_auc, 3) }}</div><span class="caption">{{ $active->churn_algorithm }} · baseline 0,500</span></div>
    <div class="kpi"><span class="label">Segmentasi · silhouette</span><div class="v">{{ Setia::num($active->segment_silhouette, 3) }}</div><span class="caption">k = {{ $active->segment_k }} · ARI stabilitas {{ Setia::num($m['segment']['metrics']['stability_ari'] ?? null, 3) }}</span></div>
    <div class="kpi"><span class="label">Rekomendasi · Hit@5</span><div class="v">{{ Setia::pct($active->rules_hit_at5, 1) }}</div><span class="caption">vs produk terlaris {{ Setia::pct($m['rules']['evaluation']['popular_baseline'] ?? null, 1) }}</span></div>
    <div class="kpi"><span class="label">Association rules</span><div class="v">{{ Setia::num($active->rules_count) }}</div><span class="caption">min support {{ Setia::pct($m['rules']['min_support'] ?? null, 1) }} · lift ≥ {{ Setia::num($m['rules']['min_lift'] ?? null) }}</span></div>
</div>

<div class="grid g-2 section">
    <div class="panel">
        <div class="panel-head"><h2>Prediksi churn 90 hari</h2></div>
        <div class="panel-body">
            <dl class="dl">
                <dt>Fitur</dt><dd>{{ implode(', ', $m['churn']['features'] ?? []) }}</dd>
                <dt>Pelanggan berlabel</dt><dd>{{ Setia::num($m['churn']['n_customers'] ?? null) }} · churn {{ Setia::pct($m['churn']['churn_rate'] ?? null, 1) }}</dd>
                <dt>Threshold (Youden’s J)</dt><dd>{{ Setia::num($active->churn_threshold, 3) }}</dd>
                <dt>Precision · Recall · F1</dt><dd>{{ Setia::num($m['churn']['metrics']['test_precision'] ?? null, 3) }} · {{ Setia::num($m['churn']['metrics']['test_recall'] ?? null, 3) }} · {{ Setia::num($m['churn']['metrics']['test_f1'] ?? null, 3) }}</dd>
            </dl>
            <span class="label" style="display:block;margin-top:16px">ROC-AUC 5-fold CV per algoritma</span>
            @foreach (($m['churn']['metrics']['cv_roc_auc'] ?? []) as $alg => $auc)
                <div class="hbar"><span>{{ $alg }}</span><span class="t"><span class="f" style="display:block;width:{{ $auc * 100 }}%;background:{{ $alg === ($m['churn']['algorithm'] ?? '') ? 'var(--blue-600)' : 'var(--ink-300)' }}"></span></span><span class="num">{{ Setia::num($auc, 3) }}</span></div>
            @endforeach
        </div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Segmentasi K-Means</h2></div>
        <div class="panel-body">
            <dl class="dl">
                <dt>Fitur</dt><dd>{{ implode(', ', $m['segment']['features'] ?? []) }}</dd>
                <dt>Praproses</dt><dd>{{ $m['segment']['preprocessing'] ?? '' }}</dd>
                <dt>Davies-Bouldin</dt><dd>{{ Setia::num($m['segment']['metrics']['davies_bouldin'] ?? null, 3) }}</dd>
                <dt>Cluster terkecil</dt><dd>{{ Setia::pct($m['segment']['metrics']['min_cluster_share'] ?? null, 1) }}</dd>
            </dl>
            <p class="caption" style="margin-top:12px">k = 5 dipilih karena k = 3 mencampur pelanggan LOYAL (churn aktual ± 16 %) dengan pelanggan yang mulai menjauh (± 44 %); lihat notebook bagian 3.4.</p>
            <span class="label" style="display:block;margin-top:16px">Pilihan min_support (uji temporal Hit@5)</span>
            <table class="table compact"><thead><tr><th class="num">Support</th><th class="num">Rule</th><th class="num">Produk pemicu</th><th class="num">Hit@5</th></tr></thead>
                <tbody>@foreach (($m['rules']['evaluation']['support_comparison'] ?? []) as $c)
                    <tr @if (($c['min_support'] ?? null) == ($m['rules']['min_support'] ?? null)) style="background:var(--blue-50)" @endif><td class="num">{{ Setia::pct($c['min_support'], 2) }}</td><td class="num">{{ Setia::num($c['Jumlah rule']) }}</td><td class="num">{{ Setia::num($c['Produk pemicu']) }}</td><td class="num">{{ Setia::pct($c['Hit@5'], 1) }}</td></tr>
                @endforeach</tbody></table>
        </div>
    </div>
</div>
@endif

<div class="grid g-2 section">
    <div class="panel">
        <div class="panel-head"><h2>Versi model</h2><span class="caption">rollback: ganti <code>models/current.json</code> lalu sinkronkan</span></div>
        <table class="table compact"><thead><tr><th>Versi</th><th>Status</th><th class="num">AUC</th><th class="num">Silhouette</th><th class="num">Rule</th></tr></thead>
            <tbody>@foreach ($versions as $v)
                <tr><td>{{ $v->version }}</td><td><span class="badge {{ $v->status === 'active' ? 'badge-risk-rendah' : 'badge-none' }}">{{ $v->status }}</span></td>
                    <td class="num">{{ Setia::num($v->churn_test_auc, 3) }}</td><td class="num">{{ Setia::num($v->segment_silhouette, 3) }}</td><td class="num">{{ Setia::num($v->rules_count) }}</td></tr>
            @endforeach</tbody></table>
        <div class="panel-foot caption">Quality gate: ROC-AUC ≥ 0,70 dan tidak turun > 0,02 · silhouette ≥ 0,20 · cluster terkecil ≥ 5 % · rule ≥ 20.</div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Riwayat job</h2></div>
        <table class="table compact"><thead><tr><th>Job</th><th>Status</th><th class="num">Baris</th><th>Mulai</th><th class="num">Durasi</th></tr></thead>
            <tbody>@forelse ($runs as $r)
                <tr title="{{ $r->message }}"><td>{{ $r->job_name }}</td>
                    <td><span class="badge {{ ['success' => 'badge-risk-rendah', 'failed' => 'badge-kritis', 'running' => 'badge-info'][$r->status] ?? 'badge-none' }}">{{ $r->status }}</span></td>
                    <td class="num">{{ Setia::num($r->rows_affected) }}</td><td class="nowrap">{{ Setia::date($r->started_at, 'd M H:i:s') }}</td>
                    <td class="num">{{ $r->finished_at ? $r->started_at->diffInSeconds($r->finished_at).' dtk' : '…' }}</td></tr>
            @empty<tr><td colspan="5" class="muted">Belum ada job.</td></tr>@endforelse</tbody></table>
    </div>
</div>
@endsection
