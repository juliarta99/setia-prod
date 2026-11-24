@extends('layouts.app')
@section('title', 'Invoice')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div><h1>Invoice</h1><p class="lead">{{ Setia::num($rows->total()) }} invoice. Invoice baru langsung menghitung ulang keputusan pelanggannya.</p></div>
    <a class="btn btn-primary" href="{{ route('invoice.create') }}">Buat invoice baru</a>
</div>
<div class="panel">
    <div class="panel-head">
        <form class="filters" method="GET" style="margin:0">
            <div class="field"><label>Cari no. invoice / ID pelanggan</label><input class="input" name="q" value="{{ $filters['q'] ?? '' }}" style="width:220px"></div>
            <div class="field"><label>Sumber</label><select class="input" name="sumber"><option value="">Semua</option>
                <option value="web" @selected(($filters['sumber'] ?? '') === 'web')>Dibuat di web</option>
                <option value="dataset" @selected(($filters['sumber'] ?? '') === 'dataset')>Dataset</option></select></div>
            <button class="btn btn-secondary">Terapkan</button>
        </form>
    </div>
    <div class="table-wrap"><table class="table">
        <thead><tr><th>No. invoice</th><th>Tanggal</th><th>Pelanggan</th><th>Negara</th><th class="num">Produk</th><th class="num">Total</th></tr></thead>
        <tbody>@forelse ($rows as $inv)
            <tr class="link" data-href="{{ route('invoice.show', $inv) }}">
                <td>{{ $inv->invoice_no }} @if ($inv->source === 'web')<span class="badge badge-info">web</span>@endif @if ($inv->is_cancelled)<span class="badge badge-none">batal</span>@endif</td>
                <td>{{ Setia::date($inv->invoice_date, 'd M Y H:i') }}</td>
                <td><a href="{{ route('pelanggan.show', $inv->customer_id) }}">#{{ $inv->customer_id }}</a></td>
                <td>{{ $inv->country }}</td>
                <td class="num">{{ $inv->items_count }}</td>
                <td class="num">{{ Setia::money($inv->items_sum_line_total, 2) }}</td>
            </tr>
        @empty
            <tr><td colspan="6"><div class="empty"><b>Tidak ada invoice.</b>Impor data dengan <code>php artisan setia:import</code>.</div></td></tr>
        @endforelse</tbody>
    </table></div>
    @include('partials.pager', ['page' => $rows])
</div>
@endsection
