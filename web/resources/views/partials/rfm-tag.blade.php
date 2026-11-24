{{-- Param: $rfm (MlRfmSegment), $p (profil, opsional untuk skor) --}}
@if ($rfm)
<span class="rfm-tag" title="{{ $rfm->name_en }}">{{ $rfm->name_id }}@isset($p) <span class="sc">· {{ $p->r_score }}-{{ $p->f_score }}-{{ $p->m_score }}</span>@endisset</span>
@else<span class="muted">–</span>@endif
