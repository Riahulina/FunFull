@props([
    'value',
    'label',
    'trend' => null,
    'trendTone' => 'good', // good | warn | neutral
    'tone' => 'green',     // green | yellow | orange | blue | red
])

<div class="ds-stat">
    <div class="ds-stat-ico is-{{ $tone }}">
        {{ $slot }}
    </div>
    <div class="ds-stat-meta">
        <p class="ds-stat-val">{{ $value }}</p>
        <p class="ds-stat-label">{{ $label }}</p>
        @if ($trend)
            <span class="ds-stat-trend {{ $trendTone === 'warn' ? 'is-warn' : ($trendTone === 'neutral' ? 'is-neutral' : '') }}">
                {{ $trend }}
            </span>
        @endif
    </div>
</div>
