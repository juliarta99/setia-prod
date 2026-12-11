@extends('layouts.app')
@section('title', 'Invoice baru')
@php use App\Support\Setia; @endphp
@section('content')
<div class="breadcrumb"><a href="{{ route('invoice.index') }}">Invoice</a> / baru</div>
<div class="page-head">
    <div><h1>Invoice baru</h1>
        <p class="lead">Setelah disimpan, fitur pelanggan dihitung ulang dari seluruh riwayatnya dan keempat lapisan keputusan diperbarui. Tanggal invoice: <b>{{ Setia::date($invoiceDate, 'd M Y H:i') }}</b> (mode {{ config('setia.date_mode') }}).</p></div>
</div>

<form method="POST" action="{{ route('invoice.store') }}" id="invoice-form" class="grid g-3-2" autocomplete="off">
    @csrf
    <div class="stack" style="gap:24px">
        <div class="panel">
            <div class="panel-head"><h2>Pelanggan</h2></div>
            <div class="panel-body filters" style="margin:0">
                <div class="field ac" style="width:260px">
                    <label for="cust">ID pelanggan</label>
                    <input class="input" id="cust" placeholder="ketik ID, mis. 14590" value="{{ old('customer_id', $customer?->id) }}" data-ac="customer">
                    <input type="hidden" name="customer_id" id="customer_id" value="{{ old('customer_id', $customer?->id) }}">
                    <div class="ac-list"></div>
                </div>
                <label class="row" style="gap:6px;height:36px"><input type="checkbox" name="new_customer" value="1" id="new_customer" @checked(old('new_customer'))> Pelanggan baru</label>
                <div class="field" id="country-field" style="display:none"><label for="country">Negara</label><input class="input" name="country" id="country" value="{{ old('country', 'United Kingdom') }}"></div>
            </div>
            <div class="panel-foot caption" id="cust-info">
                @if ($customer)Pelanggan #{{ $customer->id }} · {{ $customer->country }} @if ($customer->profile) · saat ini {{ $customer->profile->segment_code }} · {{ $customer->profile->rfm?->name_id }} · urgensi {{ $customer->profile->urgency }}@endif
                @else Pilih pelanggan yang sudah ada, atau centang “Pelanggan baru”.@endif
            </div>
        </div>

        <div class="panel">
            <div class="panel-head">
                <h2>Produk</h2>
                {{-- <span class="caption">batas jumlah {{ Setia::num($cap['Quantity']) }} & harga {{ Setia::money($cap['Price'], 2) }} per baris (capping data training)</span> --}}
            </div>
            <div class="panel-body">
                <div class="field ac">
                    <label for="prod">Tambah produk</label>
                    <input class="input" id="prod" placeholder="ketik nama produk, mis. regency teacup" data-ac="product">
                    <div class="ac-list"></div>
                </div>
            </div>
            <table class="table compact" id="items">
                <thead><tr><th>Produk</th><th class="num" style="width:110px">Jumlah</th><th class="num" style="width:120px">Harga (£)</th><th class="num" style="width:110px">Subtotal</th><th style="width:40px"></th></tr></thead>
                <tbody></tbody>
                <tfoot><tr><td colspan="3" class="num strong">Total</td><td class="num strong" id="total">£ 0</td><td></td></tr></tfoot>
            </table>
            <div class="empty" id="items-empty">Belum ada produk.</div>
        </div>
        <div><button class="btn btn-primary" type="submit" id="save-btn">Simpan invoice & hitung ulang prediksi</button></div>
    </div>

    <div class="panel" style="align-self:start">
        <div class="panel-head"><h2>Sering dibeli bersama</h2></div>
        <div class="panel-body" id="recs"><p class="muted">Tambahkan produk untuk melihat rekomendasi dari association rules.</p></div>
    </div>
</form>
@endsection
@push('scripts')
<script>
setiaInvoiceForm({
    cap: @json($cap),
    lookupProduct: @json(route('lookup.produk')), lookupCustomer: @json(route('lookup.pelanggan')),
    recsUrl: @json(route('rekomendasi.cart')), old: @json(old('items', [])),
});
</script>
@endpush
