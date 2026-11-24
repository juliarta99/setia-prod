{{-- Param: $u (KRITIS|TINGGI|SEDANG|RUTIN) --}}
<span class="{{ \App\Support\Setia::urgencyClass($u) }}">{{ $u ?? '–' }}</span>
