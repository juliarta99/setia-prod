@extends('layouts.app')
@section('title', 'Prioritas')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div>
        <h1>Prioritas penanganan</h1>
        <p class="lead">Kerjakan dari atas: urutan pertama urgensi, lalu <b>kerugian yang diharapkan</b> (peluang churn × total belanja). Pelanggan yang sudah dicatat tindakannya keluar dari antrean terbuka.</p>
    </div>
</div>

<div class="grid g-2-3">
    <div class="panel">
        <div class="panel-head"><h2>Urgensi = nilai × risiko</h2></div>
        <div class="panel-body">
            @include('partials.priority-matrix', ['rules' => $rules, 'counts' => $counts])
            <p class="caption" style="margin-top:10px">Angka = jumlah pelanggan. Klik sel untuk menyaring. Dasar: Verbeke dkk. (2012); Ascarza (2018).</p>
        </div>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Batas waktu penanganan</h2></div>
        <div class="panel-body">
            <dl class="dl">
                @foreach (['KRITIS', 'TINGGI', 'SEDANG', 'RUTIN'] as $u)
                    <dt>@include('partials.badge-urgency', ['u' => $u])</dt><dd>{{ $sla[$u] ?? '' }}</dd>
                @endforeach
            </dl>
            <p class="caption" style="margin-top:12px">Isi strategi untuk setiap pelanggan diambil dari sel Matriks RFM-nya, bukan ditulis manual.</p>
        </div>
    </div>
</div>

<div class="section panel">
    <div class="panel-head" style="flex-wrap:wrap">
        <form class="filters" method="GET" style="margin:0">
            <div class="field"><label>Urgensi</label>
                <select class="input" name="urgensi">
                    <option value="">KRITIS + TINGGI</option>
                    @foreach (['KRITIS', 'TINGGI', 'SEDANG', 'RUTIN', 'SEMUA'] as $u)<option value="{{ $u }}" @selected(($filters['urgensi'] ?? '') === $u)>{{ $u === 'SEMUA' ? 'Semua' : $u }}</option>@endforeach
                </select></div>
            <div class="field"><label>Segmen</label>
                <select class="input" name="segmen"><option value="">Semua</option>
                    @foreach (Setia::SEGMENTS as $s)<option @selected(($filters['segmen'] ?? '') === $s)>{{ $s }}</option>@endforeach</select></div>
            <div class="field"><label>Sel matriks</label>
                <select class="input" name="sel"><option value="">Semua</option>
                    @foreach ($rfmSegments as $s)<option value="{{ $s->code }}" @selected(($filters['sel'] ?? '') === $s->code)>{{ $s->name_id }}</option>@endforeach</select></div>
            <div class="field"><label>Tampilkan</label>
                <select class="input" name="tampilkan">
                    <option value="terbuka" @selected(($filters['tampilkan'] ?? 'terbuka') === 'terbuka')>Belum ditindaklanjuti</option>
                    <option value="semua" @selected(($filters['tampilkan'] ?? '') === 'semua')>Semua</option></select></div>
            @if (!empty($filters['nilai']))<input type="hidden" name="nilai" value="{{ $filters['nilai'] }}">@endif
            @if (!empty($filters['risiko']))<input type="hidden" name="risiko" value="{{ $filters['risiko'] }}">@endif
            <button class="btn btn-secondary">Terapkan</button>
        </form>
        <div class="row">
            @if (!empty($filters['nilai']))<span class="chip">Nilai {{ $filters['nilai'] }} <a href="{{ request()->fullUrlWithoutQuery(['nilai']) }}" aria-label="hapus">×</a></span>@endif
            @if (!empty($filters['risiko']))<span class="chip">Risiko {{ $filters['risiko'] }} <a href="{{ request()->fullUrlWithoutQuery(['risiko']) }}" aria-label="hapus">×</a></span>@endif
        </div>
    </div>
    @include('pages._queue-table', ['rows' => $rows])
    @include('partials.pager', ['page' => $rows])
</div>
@endsection
