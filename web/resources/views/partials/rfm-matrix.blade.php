{{-- Matriks RFM 5×5 (DESIGN_SYSTEM §6.7). Param: $counts ["r,fm" => n], $sel (["r"=>, "fm"=>] opsional) --}}
@php $cells = \App\Support\Setia::rfmCells(); @endphp
<div class="rfm">
    @for ($r = 5; $r >= 1; $r--)
        <div class="ax">R = {{ $r }}</div>
        @for ($fm = 1; $fm <= 5; $fm++)
            @php $s = $cells["$r,$fm"] ?? null; $n = $counts["$r,$fm"] ?? 0; $isSel = isset($sel) && $sel['r'] == $r && $sel['fm'] == $fm; @endphp
            <a class="cell g-{{ $s?->action_group }} {{ $isSel ? 'sel' : '' }}" href="{{ route('matriks.index', ['r' => $r, 'fm' => $fm]) }}#daftar" title="{{ $s?->name_en }}: {{ $s?->strategy }}">
                <span class="nm">{{ $s?->name_id }}</span>
                <span class="n">{{ \App\Support\Setia::num($n) }}</span>
            </a>
        @endfor
    @endfor
    <div></div>
    @for ($fm = 1; $fm <= 5; $fm++)<div class="ax">FM = {{ $fm }}</div>@endfor
</div>
<div class="axis-note"><span>R: makin atas makin baru belanja</span><span>FM: makin kanan makin sering & besar belanjanya</span></div>
<div class="legend" style="margin-top:10px">
    @foreach (\App\Support\Setia::GROUP_LABELS as $g => $label)<span><i class="g-{{ $g }}"></i>{{ $label }}</span>@endforeach
</div>
