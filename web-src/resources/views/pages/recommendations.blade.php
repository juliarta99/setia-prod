@extends('layouts.app')
@section('title', 'Rekomendasi produk')
@php use App\Support\Setia; @endphp
@section('content')
<div class="page-head">
    <div><h1>Rekomendasi produk</h1>
        <p class="lead">Coba isi keranjang. Produk direkomendasikan dari {{ Setia::num($n) }} association rules (FP-Growth); bila tidak ada rule yang cocok, diisi produk terlaris.</p></div>
</div>
<div class="grid g-2-3">
    <div class="panel">
        <div class="panel-head"><h2>Keranjang</h2></div>
        <form class="panel-body stack" method="GET" id="cart-form" autocomplete="off">
            <div class="field ac"><label for="prod">Tambah produk</label>
                <input class="input" id="prod" placeholder="ketik nama produk" data-ac="product" data-lookup="{{ route('lookup.produk') }}"><div class="ac-list"></div></div>
            <div id="cart">
                @foreach ($items as $it)<div class="cart-item"><span>{{ $it }}</span><input type="hidden" name="items[]" value="{{ $it }}"><button type="button" class="btn btn-ghost btn-sm" data-remove>Hapus</button></div>@endforeach
            </div>
            <div class="row">
                <button class="btn btn-primary">Lihat rekomendasi</button>
                <a class="btn btn-secondary" href="{{ route('rekomendasi.index', ['items' => ['GREEN REGENCY TEACUP AND SAUCER', 'PINK REGENCY TEACUP AND SAUCER']]) }}">Contoh: teacup Regency</a>
            </div>
        </form>
    </div>
    <div class="panel">
        <div class="panel-head"><h2>Rekomendasi</h2>@if ($result && $result['source'] === 'db')<span class="badge badge-none">cadangan DB (ML service offline)</span>@endif</div>
        @if ($result && $result['items'])
            <table class="table">
                <thead><tr><th>Produk</th><th>Karena membeli</th><th class="num">Confidence</th><th class="num">Lift</th></tr></thead>
                <tbody>@foreach ($result['items'] as $r)
                    <tr><td class="strong">{{ $r['product'] }}</td>
                        <td>@if ($r['source'] === 'association_rule'){{ implode(' + ', $r['because_of']) }}@else<span class="muted">produk terlaris</span>@endif</td>
                        <td class="num">{{ $r['confidence'] !== null ? Setia::pct($r['confidence']) : '–' }}</td>
                        <td class="num">{{ $r['lift'] !== null ? Setia::num($r['lift'], 1).'×' : '–' }}</td></tr>
                @endforeach</tbody>
            </table>
            <div class="panel-foot caption">Confidence = peluang produk ikut dibeli bila isi keranjang dibeli. Lift = berapa kali lebih mungkin dibanding kebetulan.</div>
        @else
            <div class="empty"><b>Keranjang masih kosong.</b>Tambahkan satu atau beberapa produk, atau klik contoh teacup Regency.</div>
        @endif
    </div>
</div>
<div class="section panel">
    <div class="panel-head"><h2>15 rule dengan lift tertinggi</h2></div>
    <table class="table compact">
        <thead><tr><th>Jika membeli</th><th>Maka juga membeli</th><th class="num">Support</th><th class="num">Confidence</th><th class="num">Lift</th></tr></thead>
        <tbody>@foreach ($top as $r)
            <tr><td>{{ implode(' + ', $r->antecedents) }}</td><td class="strong">{{ implode(' + ', $r->consequents) }}</td>
                <td class="num">{{ Setia::pct($r->support, 2) }}</td><td class="num">{{ Setia::pct($r->confidence) }}</td><td class="num">{{ Setia::num($r->lift, 1) }}×</td></tr>
        @endforeach</tbody>
    </table>
</div>
@endsection
@push('scripts')<script>setiaCartForm();</script>@endpush
