@extends('layouts.app')
@section('title', 'Simulasi')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div><h1>Simulasi keputusan</h1>
        <p class="lead">Ubah perilaku pelanggan, lihat keempat lapisan keputusan berubah. Preset A–H sama dengan studi kasus di notebook §6.3. Simulasi tidak mengubah database.</p></div>
</div>
<div class="panel">
    <div class="panel-head"><h2>Preset kasus</h2></div>
    <div class="panel-body row">
        @foreach ($presets as $k => [$label, $v])
            <a class="btn {{ $preset === $k ? 'btn-primary' : 'btn-secondary' }} btn-sm" href="{{ route('simulasi.index', ['preset' => $k]) }}" title="{{ $label }}">{{ $k }} · {{ $label }}</a>
        @endforeach
    </div>
</div>
<div class="grid g-2-3 section" style="margin-top:24px">
    <form class="panel" method="GET">
        <div class="panel-head"><h2>Perilaku pelanggan</h2></div>
        <div class="panel-body stack">
            @foreach ($fields as $k => $label)
                <div class="field"><label for="{{ $k }}">{{ $label }}</label>
                    <input class="input @error($k) err @enderror" type="number" step="any" min="0" id="{{ $k }}" name="{{ $k }}" value="{{ old($k, $input[$k] ?? '') }}" required>
                    @error($k)<span class="error-text">{{ $message }}</span>@enderror</div>
            @endforeach
            <button class="btn btn-primary">Hitung keputusan</button>
        </div>
    </form>
    <div class="stack" style="gap:16px">
        @if ($result && empty($result['error']))
            @php $r = $result; @endphp
            <div class="decision" style="grid-template-columns:repeat(3,1fr)">
                <div class="col"><span class="q">SIAPA</span><span class="a">@include('partials.segment-tag', ['code' => $r['segment']['code']])</span><span class="d">{{ $r['segment']['name'] }}</span><span class="src">K-Means k = 5</span></div>
                <div class="col"><span class="q">STRATEGI</span><span class="a">{{ $r['rfm']['name_id'] }}</span>
                    <span class="d muted">{{ $r['rfm']['segment'] }} · R-F-M {{ $r['rfm']['r'] }}-{{ $r['rfm']['f'] }}-{{ $r['rfm']['m'] }} (FM {{ $r['rfm']['fm'] }})</span>
                    <span class="d">{{ $r['rfm']['strategy'] }}</span><span class="src">Samidi dkk. (2023) · Robo dkk. (2024)</span></div>
                <div class="col"><span class="q">SEBERAPA CEPAT</span><span class="a">@include('partials.badge-urgency', ['u' => $r['priority']['urgency']])</span>
                    <span class="d">{{ $sla[$r['priority']['urgency']] ?? $r['priority']['sla'] }}</span>
                    <span class="d">Risiko @include('partials.badge-risk', ['level' => $r['churn']['risk_level'], 'p' => $r['churn']['probability']])</span>
                    <span class="d">{{ Setia::valueLabel($r['priority']['value_tier']) }}</span><span class="src">Random Forest × nilai FM</span></div>
            </div>
            <div class="why"><span class="label">Kenapa?</span><ul>@foreach ($r['reasons'] as $x)<li>{{ $x }}</li>@endforeach</ul></div>
            <div class="panel"><div class="panel-body"><dl class="dl">
                <dt>CustomerAge</dt><dd>{{ Setia::num($r['features']['customer_age']) }} hari</dd>
                <dt>RecencyRatio</dt><dd>{{ Setia::num($r['features']['recency_ratio'], 2) }}×</dd>
                <dt>Kerugian yang diharapkan</dt><dd>{{ Setia::money($r['priority']['expected_loss']) }}</dd>
            </dl></div></div>
        @elseif ($result && !empty($result['error']))
            <div class="alert alert-error">Input ditolak ML service. Periksa kembali angka yang dimasukkan.</div>
        @else
            <div class="panel"><div class="empty"><b>Pilih preset atau isi perilaku pelanggan.</b>Coba preset B (loyal tetapi berisiko) lalu E (berisiko tetapi aman) untuk melihat mengapa segmen dan prediksi churn dipakai bersama.</div></div>
        @endif
    </div>
</div>
@endsection
