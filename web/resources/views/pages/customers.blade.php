@extends('layouts.app')
@section('title', 'Pelanggan')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div><h1>Pelanggan</h1>
        <p class="lead">{{ Setia::num($rows->total()) }} pelanggan sesuai filter. Klik baris untuk melihat keputusan lengkap.</p></div>
    <a class="btn btn-primary" href="{{ route('invoice.create') }}">Buat invoice baru</a>
</div>
<div class="panel">
    <div class="panel-head">
        <form class="filters" method="GET" style="margin:0">
            <div class="field"><label>Cari ID</label><input class="input" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="mis. 14590" style="width:130px"></div>
            <div class="field"><label>Segmen</label><select class="input" name="segmen"><option value="">Semua</option>
                @foreach (Setia::SEGMENTS as $s)<option @selected(($filters['segmen'] ?? '') === $s)>{{ $s }}</option>@endforeach</select></div>
            <div class="field"><label>Sel matriks</label><select class="input" name="sel"><option value="">Semua</option>
                @foreach ($rfmSegments as $s)<option value="{{ $s->code }}" @selected(($filters['sel'] ?? '') === $s->code)>{{ $s->name_id }}</option>@endforeach</select></div>
            <div class="field"><label>Risiko churn</label><select class="input" name="risiko"><option value="">Semua</option>
                @foreach (Setia::RISKS as $s)<option @selected(($filters['risiko'] ?? '') === $s)>{{ $s }}</option>@endforeach</select></div>
            <div class="field"><label>Urgensi</label><select class="input" name="urgensi"><option value="">Semua</option>
                @foreach (Setia::URGENCIES as $s)<option @selected(($filters['urgensi'] ?? '') === $s)>{{ $s }}</option>@endforeach</select></div>
            <div class="field"><label>Urutkan</label><select class="input" name="urut">
                @foreach (['urgensi' => 'Urgensi', 'belanja' => 'Total belanja', 'peluang' => 'Peluang churn', 'terakhir' => 'Terakhir belanja'] as $k => $v)<option value="{{ $k }}" @selected(($filters['urut'] ?? 'urgensi') === $k)>{{ $v }}</option>@endforeach</select></div>
            <button class="btn btn-secondary">Terapkan</button>
        </form>
    </div>
    @if ($rows->count())
    <div class="table-wrap"><table class="table">
        <thead><tr><th>Pelanggan</th><th>Segmen</th><th>Sel matriks</th><th>Risiko churn</th><th>Urgensi</th>
            <th class="num">Terakhir belanja</th><th class="num">Invoice</th><th class="num">Total belanja</th></tr></thead>
        <tbody>
        @foreach ($rows as $r)
            <tr class="link" data-href="{{ route('pelanggan.show', $r->customer_id) }}">
                <td class="cust"><b>#{{ $r->customer_id }}</b><span>{{ $r->country }}</span></td>
                <td>@include('partials.segment-tag', ['code' => $r->segment_code])</td>
                <td>@include('partials.rfm-tag', ['rfm' => $r->rfm, 'p' => $r])</td>
                <td>@include('partials.badge-risk', ['level' => $r->risk_level, 'p' => $r->churn_probability])</td>
                <td>@include('partials.badge-urgency', ['u' => $r->urgency])</td>
                <td class="num">{{ Setia::num($r->recency) }} hari</td>
                <td class="num">{{ Setia::num($r->frequency) }}</td>
                <td class="num">{{ Setia::money($r->monetary) }}</td>
            </tr>
        @endforeach
        </tbody></table></div>
    @else
        <div class="empty"><b>Tidak ada pelanggan yang cocok.</b>Ubah filter, atau pastikan scoring sudah dijalankan di menu Model.</div>
    @endif
    @include('partials.pager', ['page' => $rows])
</div>
@endsection
