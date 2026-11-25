@extends('layouts.app')
@section('title', 'Matriks RFM')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div><h1>Matriks Strategi RFM</h1>
        <p class="lead">Strategi tidak ditentukan sendiri: skor <b>R</b> (Recency) dan <b>FM</b> (rata-rata skor Frequency & Monetary) menempatkan setiap pelanggan di salah satu dari 25 sel, dan setiap sel punya strategi dari jurnal.</p></div>
</div>

<div class="grid g-3-2">
    <div class="panel">
        <div class="panel-head"><h2>Jumlah pelanggan per sel</h2><span class="caption">klik sel untuk daftar pelanggannya</span></div>
        <div class="panel-body">@include('partials.rfm-matrix', ['counts' => $counts, 'sel' => $sel])</div>
        <div class="panel-foot caption">Rentang sel: Samidi, Suladi & Kusumaningsih (2023), Jurnal RESTI 7(6), Tabel 1.</div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Cara membaca naik-turun strategi</h2></div>
        <div class="panel-body stack" style="gap:10px">
            <p><b class="strong">R turun</b> (lama tidak belanja): bergeser dari <i>mempertahankan</i> → <i>mengingatkan</i> → <i>menyelamatkan</i>.</p>
            <p><b class="strong">R naik</b> (belanja lagi): strategi penyelamatan dihentikan, kembali ke pengembangan/loyalitas.</p>
            <p><b class="strong">FM naik</b> (makin sering & besar): dari promo massal → penawaran personal/eksklusif → program VIP.</p>
            <p class="caption">Contoh: pelanggan FM = 5 yang terus diam bergerak Juara → Pelanggan Setia → Jangan Sampai Hilang. Begitu ia belanja, R kembali 5.</p>
            @if ($edges)
            <div>
                <span class="label">Batas skor kuintil (model aktif)</span>
                <table class="table compact" style="margin-top:6px">
                    <thead><tr><th></th><th class="num">20 %</th><th class="num">40 %</th><th class="num">60 %</th><th class="num">80 %</th></tr></thead>
                    <tbody>
                        <tr><td>Recency (hari)</td>@foreach ($edges['Recency'] as $e)<td class="num">{{ Setia::num($e) }}</td>@endforeach</tr>
                        <tr><td>Frequency</td>@foreach ($edges['Frequency'] as $e)<td class="num">{{ Setia::num($e) }}</td>@endforeach</tr>
                        <tr><td>Monetary (£)</td>@foreach ($edges['Monetary'] as $e)<td class="num">{{ Setia::num($e) }}</td>@endforeach</tr>
                    </tbody>
                </table>
                <p class="caption" style="margin-top:6px">Skor kuintil 1–5 (Christy dkk., 2021). Recency dibalik: makin baru makin tinggi.</p>
            </div>
            @endif
        </div>
    </div>
</div>

<div class="section panel">
    <div class="panel-head"><h2>Strategi setiap sel</h2><span class="caption">Strategi: Robo dkk. (2024), IJISTECH 8(3), Tabel 5</span></div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Sel matriks</th><th class="num">R</th><th class="num">FM</th><th>Strategi</th><th class="num">Pelanggan</th><th class="num">Pendapatan</th><th class="num">Rata-rata prediksi churn</th></tr></thead>
        <tbody>@foreach ($segments as $s)
            @php $st = $stats[$s->code] ?? null; @endphp
            <tr class="link" data-href="{{ route('pelanggan.index', ['sel' => $s->code]) }}">
                <td class="nowrap"><span class="seg"><i class="g-{{ $s->action_group }}"></i>{{ $s->name_id }}</span><br><span class="caption">{{ $s->name_en }}</span></td>
                <td class="num">{{ $s->r_min == $s->r_max ? $s->r_min : $s->r_min.'–'.$s->r_max }}</td>
                <td class="num">{{ $s->fm_min == $s->fm_max ? $s->fm_min : $s->fm_min.'–'.$s->fm_max }}</td>
                <td>{{ $s->strategy }}</td>
                <td class="num">{{ Setia::num($st->n ?? 0) }}</td>
                <td class="num">{{ Setia::pct(($st->rev ?? 0) / $revenue) }}</td>
                <td class="num">{{ $st ? Setia::pct($st->p) : '–' }}</td>
            </tr>
        @endforeach</tbody>
    </table></div>
    <div class="panel-foot caption">Sel <i>New Customers</i> tidak diberi strategi di jurnal, sehingga memakai strategi sel tetangganya (<i>Promising</i>). Validasi di notebook bagian 5.3: churn aktual Champions ± 17 % sampai Hibernating ± 84 %.</div>
</div>

@if ($rows)
<div class="section panel" id="daftar">
    <div class="panel-head"><h2>Sel R = {{ $sel['r'] }}, FM = {{ $sel['fm'] }}: {{ $cell?->name_id }}</h2><a href="{{ route('matriks.index') }}">Tutup</a></div>
    <div class="panel-body caption" style="padding-bottom:0">Strategi: {{ $cell?->strategy }}</div>
    @include('pages._queue-table', ['rows' => $rows])
    @include('partials.pager', ['page' => $rows])
</div>
@endif
@endsection
