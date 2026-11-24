{{-- Posisi satu pelanggan di matriks, dengan posisi sebelumnya (garis putus). Param: $p, $prev (["r","fm"] atau null) --}}
@php $cells = \App\Support\Setia::rfmCells(); @endphp
<div class="rfm-mini" aria-label="Posisi pelanggan di matriks RFM">
    @for ($r = 5; $r >= 1; $r--)
        @for ($fm = 1; $fm <= 5; $fm++)
            @php $here = $p->r_score == $r && $p->fm_score == $fm; $was = $prev && $prev['r'] == $r && $prev['fm'] == $fm && ! $here; @endphp
            <div class="c g-{{ $cells["$r,$fm"]?->action_group }} {{ $here ? 'here' : '' }} {{ $was ? 'prev' : '' }}" title="R={{ $r }}, FM={{ $fm }}: {{ $cells["$r,$fm"]?->name_id }}">{{ $here ? '●' : ($was ? '○' : '') }}</div>
        @endfor
    @endfor
</div>
