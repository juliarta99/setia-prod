<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SETIA</title>
    <link rel="stylesheet" href="/css/tokens.css"><link rel="stylesheet" href="/css/app.css">
</head>
<body>
<div class="login">
    <div class="side">
        <div class="brand" style="padding:0"><b>SETIA</b><span>Sistem Prioritisasi Retensi Pelanggan Ritel</span></div>
        <div>
            <h1>Siapa yang harus dipertahankan, dengan strategi apa, dan seberapa cepat?</h1>
            <p>Segmentasi K-Means, Matriks Strategi RFM, prediksi churn, dan association rules digabung menjadi satu keputusan per pelanggan.</p>
        </div>
        <p class="caption" style="color:#AFC1EC">Kelompok 1 · Sains Data · Universitas Udayana · Data Online Retail II (UCI)</p>
    </div>
    <div class="form">
        <form method="POST" action="{{ url('/masuk') }}" class="stack" style="gap:16px">
            @csrf
            <div><h1>Masuk</h1><p class="muted" style="margin-top:4px">Gunakan akun tim retensi.</p></div>
            @if ($errors->any())<div class="alert alert-error" style="margin:0">{{ $errors->first() }}</div>@endif
            <div class="field"><label for="email">Email</label><input class="input" id="email" name="email" type="email" value="{{ old('email', 'demo@setia.test') }}" required autofocus></div>
            <div class="field"><label for="password">Kata sandi</label><input class="input" id="password" name="password" type="password" required></div>
            <button class="btn btn-primary" type="submit">Masuk</button>
            <p class="caption">Akun demo: demo@setia.test · setia2026</p>
        </form>
    </div>
</div>
</body>
</html>
