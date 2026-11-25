@php
    use App\Support\Setia;
    $nav = [
        'Kerja harian' => [
            ['ringkasan', 'ringkasan', 'Ringkasan', 'M3 10.5 12 3l9 7.5V20a1 1 0 0 1-1 1h-5v-6H9v6H4a1 1 0 0 1-1-1z'],
            ['prioritas.index', 'prioritas.*', 'Prioritas', 'M8 6h13M8 12h13M8 18h13M3.5 6h.01M3.5 12h.01M3.5 18h.01'],
            ['pelanggan.index', 'pelanggan.*', 'Pelanggan', 'M16 20v-1.5a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4V20M9 10.5a3.5 3.5 0 1 0 0-7 3.5 3.5 0 0 0 0 7ZM22 20v-1.5a4 4 0 0 0-3-3.9M15.5 3.6a3.5 3.5 0 0 1 0 6.8'],
        ],
        'Analisis' => [
            ['matriks.index', 'matriks.*', 'Matriks RFM', 'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z'],
            ['segmen.index', 'segmen.*', 'Segmen', 'M21 12a9 9 0 1 1-9-9v9z M15 3.5A9 9 0 0 1 20.5 9H15z'],
        ],
        'Transaksi' => [
            ['invoice.index', 'invoice.*', 'Invoice', 'M5 3h14v18l-3-2-2 2-2-2-2 2-2-2-3 2zM9 8h6M9 12h6'],
            ['rekomendasi.index', 'rekomendasi.*', 'Rekomendasi produk', 'M6 7h12l-1 13H7zM9 7a3 3 0 0 1 6 0'],
        ],
        'Model' => [
            ['simulasi.index', 'simulasi.*', 'Simulasi', 'M4 6h10M18 6h2M4 12h4M12 12h8M4 18h12M20 18h0M14 4v4M8 10v4M16 16v4'],
            ['model.index', 'model.*', 'Model & evaluasi', 'M9 3v3M15 3v3M9 18v3M15 18v3M3 9h3M3 15h3M18 9h3M18 15h3M6 6h12v12H6zM10 10h4v4h-4z'],
            ['cara-kerja', 'cara-kerja', 'Cara kerja', 'M12 21a9 9 0 1 0 0-18 9 9 0 0 0 0 18ZM12 16v-4M12 8h.01'],
        ],
    ];
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Ringkasan') · SETIA</title>
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
    <link rel="alternate icon" href="/favicon.ico">
    <link rel="apple-touch-icon" href="/img/logo-mark-180.png">
    <link rel="preload" href="/fonts/poppins-500.woff2" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="/css/tokens.css?v=1">
    <link rel="stylesheet" href="/css/app.css?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<div class="shell">
    <aside class="sidebar">
        <a class="brand" href="{{ route('ringkasan') }}"><img src="/img/logo-mark-putih.svg" width="32" height="32" alt=""><span class="brand-text"><b>SETIA</b></span></a>
        @foreach ($nav as $section => $items)
            <div class="nav-section">{{ $section }}</div>
            <nav class="nav">
                @foreach ($items as [$route, $pattern, $label, $icon])
                    <a href="{{ route($route) }}" class="{{ request()->routeIs($pattern) ? 'active' : '' }}">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="{{ $icon }}"/></svg><span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        @endforeach
        <div class="sidebar-foot">Kelompok 1 · Sains Data<br>Universitas Udayana<br>Data: Online Retail II (UCI)</div>
    </aside>
    <div class="main">
        <header class="topbar">
            <span title="Recency dihitung dari tanggal ini (mode {{ config('setia.date_mode') }})">Tanggal acuan <b>{{ Setia::date(Setia::today()) }}</b></span>
            <span>
                @if ($mlHealth && ($mlHealth['model_version'] ?? null))
                    <span class="dot on"></span>Model <b>{{ $mlHealth['model_version'] }}</b>
                @else
                    <span class="dot off"></span>ML service offline <span class="muted">(memakai hasil terakhir)</span>
                @endif
            </span>
            <span>{{ auth()->user()->name }}</span>
            <form method="POST" action="{{ route('logout') }}">@csrf<button class="btn btn-secondary btn-sm">Keluar</button></form>
        </header>
        <main class="content">
            @include('partials.flash')
            @yield('content')
        </main>
    </div>
</div>
@include('partials.rescore-toast')
<script src="/js/app.js?v={{ filemtime(public_path('js/app.js')) }}"></script>
@stack('scripts')
</body>
</html>
