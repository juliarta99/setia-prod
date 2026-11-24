{{-- Param: $code, $name (opsional) --}}
@if ($code)
<span class="seg" @isset($name) title="{{ $name }}" @endisset><i style="background: {{ \App\Support\Setia::SEGMENT_COLORS[$code] ?? 'var(--ink-300)' }}"></i>{{ $code }}</span>
@else<span class="muted">–</span>@endif
