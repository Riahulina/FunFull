@props([
    'id' => 'salesChart',
    'title' => 'Grafik Penjualan',
    'subtitle' => '7 Hari Terakhir',
    'labels' => ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'],
    'values' => [18, 24, 21, 29, 34, 42, 38],
    'details' => [
        'Rp1.250.000 (18 pesanan)',
        'Rp1.640.000 (24 pesanan)',
        'Rp1.480.000 (21 pesanan)',
        'Rp1.950.000 (29 pesanan)',
        'Rp2.320.000 (34 pesanan)',
        'Rp2.890.000 (42 pesanan)',
        'Rp2.000.000 (38 pesanan)',
    ],
])

@php
    $maxVal = max($values) ?: 1;
    $ceil = (int) (ceil($maxVal / 10) * 10);
    $ceil = $ceil > 0 ? $ceil : 40;
    $w = 560;
    $h = 220;
    $padL = 42;
    $padR = 18;
    $padT = 18;
    $padB = 34;
    $plotW = $w - $padL - $padR;
    $plotH = $h - $padT - $padB;
    $count = max(count($values), 2);

    $points = [];
    foreach ($values as $idx => $val) {
        $x = $padL + ($idx / ($count - 1)) * $plotW;
        $y = $padT + $plotH - ($val / $ceil) * $plotH;
        $points[] = ['x' => round($x, 2), 'y' => round($y, 2), 'val' => $val, 'label' => $labels[$idx] ?? '', 'detail' => $details[$idx] ?? $val];
    }

    // Smooth SVG cubic bezier path
    $linePath = '';
    foreach ($points as $i => $pt) {
        if ($i === 0) {
            $linePath .= "M {$pt['x']} {$pt['y']}";
        } else {
            $prev = $points[$i - 1];
            $cx = round(($prev['x'] + $pt['x']) / 2, 2);
            $linePath .= " C {$cx} {$prev['y']}, {$cx} {$pt['y']}, {$pt['x']} {$pt['y']}";
        }
    }
    $last = end($points);
    $first = $points[0];
    $baseY = $padT + $plotH;
    $areaPath = "{$linePath} L {$last['x']} {$baseY} L {$first['x']} {$baseY} Z";
@endphp

<div class="ds-card">
    <div class="ds-card-head">
        <div>
            <h3 class="ds-card-title">{{ $title }} <span style="font-weight:500;color:var(--ds-mut);font-size:13.5px;">({{ $subtitle }})</span></h3>
        </div>
        @if (trim($slot) !== '')
            <div>{{ $slot }}</div>
        @endif
    </div>

    <div class="ds-chart-box" id="{{ $id }}">
        <div class="ds-chart-tooltip" hidden></div>
        <svg class="ds-chart-svg" viewBox="0 0 {{ $w }} {{ $h }}" aria-label="{{ $title }}">
            <defs>
                <linearGradient id="{{ $id }}Grad" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stop-color="#E8B50A" stop-opacity="0.34"/>
                    <stop offset="100%" stop-color="#E8B50A" stop-opacity="0.02"/>
                </linearGradient>
            </defs>

            {{-- Grid Y --}}
            @for ($step = 0; $step <= 4; $step++)
                @php
                    $gy = $padT + ($plotH * $step / 4);
                    $gVal = (int) round($ceil - ($ceil * $step / 4));
                @endphp
                <line x1="{{ $padL }}" y1="{{ $gy }}" x2="{{ $w - $padR }}" y2="{{ $gy }}" stroke="#F1ECDA" stroke-width="1"/>
                <text x="{{ $padL - 10 }}" y="{{ $gy + 4 }}" text-anchor="end" fill="#8D8579" font-size="11" font-weight="600">{{ $gVal }}</text>
            @endfor

            {{-- Area & Line --}}
            <path d="{{ $areaPath }}" fill="url(#{{ $id }}Grad)"/>
            <path d="{{ $linePath }}" fill="none" stroke="#E8B50A" stroke-width="3.2" stroke-linecap="round"/>

            {{-- Labels & Interactive Points --}}
            @foreach ($points as $pt)
                <text x="{{ $pt['x'] }}" y="{{ $h - 10 }}" text-anchor="middle" fill="#6B645C" font-size="11.5" font-weight="600">{{ $pt['label'] }}</text>
                <circle
                    class="ds-chart-point"
                    cx="{{ $pt['x'] }}"
                    cy="{{ $pt['y'] }}"
                    r="5"
                    fill="#FFFFFF"
                    stroke="#F97316"
                    stroke-width="2.8"
                    data-chart-info="{{ $pt['label'] }}: {{ $pt['detail'] }}"
                />
            @endforeach
        </svg>
    </div>
</div>

@once
    @push('scripts')
    <script>
        document.addEventListener('mouseover', function (e) {
            const pt = e.target.closest('.ds-chart-point');
            if (!pt) return;
            const box = pt.closest('.ds-chart-box');
            const tip = box ? box.querySelector('.ds-chart-tooltip') : null;
            if (!tip) return;
            tip.textContent = pt.dataset.chartInfo || '';
            tip.hidden = false;
            pt.setAttribute('r', '7');
        });
        document.addEventListener('mouseout', function (e) {
            const pt = e.target.closest('.ds-chart-point');
            if (!pt) return;
            const box = pt.closest('.ds-chart-box');
            const tip = box ? box.querySelector('.ds-chart-tooltip') : null;
            if (tip) tip.hidden = true;
            pt.setAttribute('r', '5');
        });
    </script>
    @endpush
@endonce
