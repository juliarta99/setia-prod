{{-- Tabel antrean. Param: $rows, $compact (bool), $sla (opsional) --}}
@php use App\Support\Setia; @endphp
@if ($rows->count())
<div class="table-wrap"><table class="table {{ !empty($compact) ? 'compact' : '' }}">
    <thead><tr>
        <th>Pelanggan</th><th>Urgensi</th><th>Risiko churn</th><th>Segmen</th><th>Sel matriks</th>
        @if (empty($compact))<th class="num">Terakhir belanja</th><th class="num">Total belanja</th>@endif
        <th class="num">Kerugian diharapkan</th>
    </tr></thead>
    <tbody>
    @foreach ($rows as $r)
        <tr class="link" data-href="{{ route('pelanggan.show', $r->customer_id) }}">
            <td class="cust"><b>#{{ $r->customer_id }}</b><span>{{ $r->country }}</span></td>
            <td>@include('partials.badge-urgency', ['u' => $r->urgency])</td>
            <td>@include('partials.badge-risk', ['level' => $r->risk_level, 'p' => $r->churn_probability])</td>
            <td>@include('partials.segment-tag', ['code' => $r->segment_code])</td>
            <td>@include('partials.rfm-tag', ['rfm' => $r->rfm, 'p' => empty($compact) ? $r : null])</td>
            @if (empty($compact))
                <td class="num">{{ Setia::num($r->recency) }} hari</td>
                <td class="num">{{ Setia::money($r->monetary) }}</td>
            @endif
            <td class="num strong">{{ Setia::money($r->expected_loss) }}</td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@else
<div class="empty"><b>Tidak ada pelanggan di antrean ini.</b>Semua pelanggan KRITIS/TINGGI sudah ditindaklanjuti, atau ubah filter.</div>
@endif
