@extends('layouts.app')
@section('title', $invoice->invoice_no)
@php use App\Support\Setia; @endphp
@section('content')
<div class="breadcrumb"><a href="{{ route('invoice.index') }}">Invoice</a> / {{ $invoice->invoice_no }}</div>
<div class="page-head">
    <div><h1>Invoice {{ $invoice->invoice_no }}</h1>
        <p class="lead">{{ Setia::date($invoice->invoice_date, 'd M Y H:i') }} · pelanggan <a href="{{ route('pelanggan.show', $invoice->customer_id) }}">#{{ $invoice->customer_id }}</a> · {{ $invoice->country }}
            @if ($invoice->is_cancelled) · <span class="badge badge-none">dibatalkan</span>@endif</p></div>
</div>
<div class="panel">
    <table class="table">
        <thead><tr><th>Kode</th><th>Produk</th><th class="num">Jumlah</th><th class="num">Harga</th><th class="num">Subtotal</th></tr></thead>
        <tbody>@foreach ($invoice->items as $it)
            <tr><td>{{ $it->stock_code }}</td><td>{{ $it->description }}</td><td class="num">{{ Setia::num($it->quantity) }}</td>
                <td class="num">{{ Setia::money($it->unit_price, 2) }}</td><td class="num">{{ Setia::money($it->line_total, 2) }}</td></tr>
        @endforeach
        <tr><td colspan="4" class="num strong">Total</td><td class="num strong">{{ Setia::money($invoice->items->sum('line_total'), 2) }}</td></tr></tbody>
    </table>
</div>
@endsection
