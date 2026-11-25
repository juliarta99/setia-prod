@extends('layouts.app')
@section('title', 'Cara kerja')
@php use App\Support\Setia; $m = $meta ?? []; @endphp
@section('content')
<div class="page-head">
    <div><h1>Cara kerja SETIA</h1>
        <p class="lead">Empat model menjawab empat pertanyaan, lalu digabung menjadi satu keputusan per pelanggan. Setiap invoice baru menghitung ulang keempatnya tanpa melatih ulang model.</p></div>
</div>

<div class="steps">
    <div class="s"><span class="k">1</span><h3 style="margin-top:10px">Tipe apa?</h3><p class="muted" style="margin-top:4px">Segmentasi K-Means, k = {{ $m['segment']['k'] ?? 5 }}, 6 fitur perilaku.</p>
        <p class="caption" style="margin-top:10px">Silhouette {{ Setia::num($m['segment']['metrics']['silhouette'] ?? null, 3) }} · stabil antar-seed (ARI {{ Setia::num($m['segment']['metrics']['stability_ari'] ?? null, 3) }})</p></div>
    <div class="s"><span class="k">2</span><h3 style="margin-top:10px">Strategi apa?</h3><p class="muted" style="margin-top:4px">Skor kuintil R, F, M → Matriks Strategi RFM (10 sel, strategi dari jurnal).</p>
        <p class="caption" style="margin-top:10px">Samidi dkk. (2023); Robo dkk. (2024); Christy dkk. (2021)</p></div>
    <div class="s"><span class="k">3</span><h3 style="margin-top:10px">Seberapa cepat?</h3><p class="muted" style="margin-top:4px">Peluang churn 90 hari ({{ $m['churn']['algorithm'] ?? 'Random Forest' }}) × nilai pelanggan (FM).</p>
        <p class="caption" style="margin-top:10px">ROC-AUC uji {{ Setia::num($m['churn']['metrics']['test_roc_auc'] ?? null, 3) }} · baseline 0,500</p></div>
    <div class="s"><span class="k">4</span><h3 style="margin-top:10px">Produk apa?</h3><p class="muted" style="margin-top:4px">Association rules FP-Growth dari riwayat keranjang.</p>
        <p class="caption" style="margin-top:10px">Hit@5 {{ Setia::pct($m['rules']['evaluation']['hit_rate_at_k'] ?? null, 1) }} vs terlaris {{ Setia::pct($m['rules']['evaluation']['popular_baseline'] ?? null, 1) }}</p></div>
</div>

<div class="grid g-2 section">
    <div class="panel">
        <div class="panel-head"><h2>Mengapa segmen dan churn dipakai bersama</h2></div>
        <div class="panel-body stack">
            <p><b class="strong">Segmen menggambarkan riwayat.</b> Pelanggan yang 20 kali belanja tetap LOYAL walau sudah lama diam.</p>
            <p><b class="strong">Model churn membaca perubahan.</b> <code>RecencyRatio</code> membandingkan lama diam dengan ritme belanja biasanya: 60 hari diam itu wajar bagi yang belanja tiap 90 hari, tetapi mengkhawatirkan bagi yang biasanya belanja tiap 10 hari.</p>
            <p><b class="strong">Urgensi menggabungkan nilai dan risiko.</b> Pelanggan HILANG bernilai kecil berisiko tinggi, tetapi mengejarnya secara personal tidak sebanding; cukup kampanye otomatis.</p>
            <p class="caption">Di data historis (notebook bagian 6.2): LOYAL berisiko RENDAH churn aktual ± 13 %, berisiko SEDANG ± 42 %, berisiko TINGGI hampir semuanya pergi.</p>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Aturan urgensi</h2></div>
        <div class="panel-body">@include('partials.priority-matrix', ['rules' => $rules, 'counts' => $counts])
            <p class="caption" style="margin-top:10px">Nilai = skor FM matriks RFM. Risiko: RENDAH &lt; 0,4 · SEDANG 0,4–0,7 · TINGGI ≥ 0,7. Dasar: Verbeke dkk. (2012); Ascarza (2018).</p></div>
    </div>
</div>

<div class="section panel">
    <div class="panel-head"><h2>Desain data & pembaruan model</h2></div>
    <div class="panel-body grid g-2">
        <div class="stack">
            <p><b class="strong">Label churn tanpa kebocoran.</b> Fitur dihitung dari transaksi sebelum titik potong; label = tidak belanja dalam 90 hari sesudahnya (Kaufman dkk., 2012; Buckinx & Van den Poel, 2005).</p>
            <p><b class="strong">Data:</b> {{ Setia::num($m['data']['n_transactions'] ?? null) }} baris transaksi bersih, {{ Setia::date($m['data']['period_start'] ?? null) }} – {{ Setia::date($m['data']['period_end'] ?? null) }}.</p>
        </div>
        <div class="stack">
            <p><b class="strong">Scoring</b> setiap malam dan setiap ada invoice baru (Recency bertambah setiap hari).</p>
            <p><b class="strong">Retrain</b> bulanan dengan quality gate; versi lama tetap tersimpan untuk rollback.</p>
        </div>
    </div>
</div>

<div class="section panel">
    <div class="panel-head"><h2>Daftar pustaka</h2></div>
    <div class="panel-body">
        <p class="ref">Ascarza, E. (2018). Retention futility: Targeting high-risk customers might be ineffective. <i>Journal of Marketing Research, 55</i>(1), 80–98.</p>
        <p class="ref">Buckinx, W., & Van den Poel, D. (2005). Customer base analysis: Partial defection of behaviourally loyal clients in a non-contractual FMCG retail setting. <i>European Journal of Operational Research, 164</i>(1), 252–268.</p>
        <p class="ref">Christy, A. J., Umamakeswari, A., Priyatharsini, L., & Neyaa, A. (2021). RFM ranking: An effective approach to customer segmentation. <i>Journal of King Saud University – Computer and Information Sciences, 33</i>(10), 1251–1257.</p>
        <p class="ref">Kaufman, S., Rosset, S., Perlich, C., & Stitelman, O. (2012). Leakage in data mining: Formulation, detection, and avoidance. <i>ACM TKDD, 6</i>(4), 1–21.</p>
        <p class="ref">Robo, S., Melani, P. I., Fernatyanan, P., Widiantoro, M. R., & Bariyyah, S. K. (2024). The application of customers segmentation using RFM analysis method and K-Means clustering to improve marketing strategy. <i>IJISTECH, 8</i>(3), 200–211.</p>
        <p class="ref">Samidi, S., Suladi, R. Y., & Kusumaningsih, D. (2023). Comparison of the RFM model’s actual value and score value for clustering. <i>Jurnal RESTI, 7</i>(6), 1430–1438.</p>
        <p class="ref">Verbeke, W., Dejaeger, K., Martens, D., Hur, J., & Baesens, B. (2012). New insights into churn prediction in the telecommunication sector: A profit driven data mining approach. <i>European Journal of Operational Research, 218</i>(1), 211–229.</p>
    </div>
</div>
@endsection
