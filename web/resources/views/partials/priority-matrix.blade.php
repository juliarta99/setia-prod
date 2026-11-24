{{-- Matriks urgensi 3×3 (DESIGN_SYSTEM §6.8). Param: $rules [VALUE][RISK] => urgency, $counts ["VALUE|RISK" => n] --}}
@php $risks = ['RENDAH', 'SEDANG', 'TINGGI']; $labels = ['TINGGI' => 'FM 4–5', 'SEDANG' => 'FM 3', 'RENDAH' => 'FM 1–2']; @endphp
<div class="prio">
    <div></div>@foreach ($risks as $rk)<div class="h">Risiko {{ $rk }}</div>@endforeach
    @foreach (['TINGGI', 'SEDANG', 'RENDAH'] as $v)
        <div class="h"><span>Nilai {{ $v }}<br>({{ $labels[$v] }})</span></div>
        @foreach ($risks as $rk)
            @php $u = $rules[$v][$rk] ?? '–'; @endphp
            <a class="u u-{{ strtolower($u) }}" href="{{ route('prioritas.index', ['nilai' => $v, 'risiko' => $rk]) }}"><b>{{ $u }}</b><span>{{ \App\Support\Setia::num($counts["$v|$rk"] ?? 0) }}</span></a>
        @endforeach
    @endforeach
</div>
