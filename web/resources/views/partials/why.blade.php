{{-- Param: $p --}}
@if (!empty($p->reasons))
<div class="why">
    <span class="label">Kenapa keputusannya begini?</span>
    <ul>@foreach ($p->reasons as $r)<li>{{ $r }}</li>@endforeach</ul>
</div>
@endif
