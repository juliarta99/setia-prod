{{-- Param: $level, $p (0..1) --}}
<span class="risk"><span class="{{ \App\Support\Setia::riskClass($level) }}">{{ $level ?? '–' }}</span>@isset($p)<span class="pct">{{ \App\Support\Setia::pct($p) }}</span>@endisset</span>
