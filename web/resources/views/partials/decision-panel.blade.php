{{-- Panel keputusan 4 lapisan (DESIGN_SYSTEM §6.5). Param: $p (profil + relasi segment, rfm), $recs (array rekomendasi) --}}
@php use App\Support\Setia; @endphp
<div class="decision">
    <div class="col">
        <span class="q">SIAPA</span>
        <span class="a">@include('partials.segment-tag', ['code' => $p->segment_code])</span>
        <span class="d">{{ $p->segment?->name }}</span>
        <span class="src">Segmentasi K-Means (k = 5, 6 fitur)</span>
    </div>
    <div class="col">
        <span class="q">STRATEGI</span>
        <span class="a">{{ $p->rfm?->name_id }}</span>
        <span class="d"><span class="muted">{{ $p->rfm?->name_en }} · skor R-F-M {{ $p->r_score }}-{{ $p->f_score }}-{{ $p->m_score }} (FM {{ $p->fm_score }})</span></span>
        <span class="d">{{ $p->rfm?->strategy }}</span>
        <span class="src">Matriks RFM: Samidi dkk. (2023) · strategi: Robo dkk. (2024)</span>
    </div>
    <div class="col">
        <span class="q">SEBERAPA CEPAT</span>
        <span class="a">@include('partials.badge-urgency', ['u' => $p->urgency])</span>
        <span class="d">{{ $sla ?? '' }}</span>
        <span class="d">Risiko churn @include('partials.badge-risk', ['level' => $p->risk_level, 'p' => $p->churn_probability])</span>
        <span class="d">{{ Setia::valueLabel($p->value_tier) }} · kerugian yang diharapkan {{ Setia::money($p->expected_loss) }}</span>
        <span class="src">Random Forest (churn 90 hari) × nilai FM</span>
    </div>
    <div class="col">
        <span class="q">TAWARKAN</span>
        @if (!empty($recs['items']))
            <ul>@foreach (array_slice($recs['items'], 0, 3) as $r)<li>{{ ucfirst(strtolower($r['product'])) }}</li>@endforeach</ul>
            <span class="d muted">sering dibeli bersama produk yang pernah ia beli</span>
        @else
            <span class="d muted">Belum ada rekomendasi.</span>
        @endif
        <span class="src">Association rules FP-Growth @if (($recs['source'] ?? '') === 'db')(cadangan DB)@endif</span>
    </div>
</div>
