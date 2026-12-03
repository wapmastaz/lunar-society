@props(['variant' => 'gold', 'label' => ''])

{{-- Medallion for a membership card: metal ring, laurel, star and a ribbon with the label. --}}
@php
    $id = 'badge-'.\Illuminate\Support\Str::random(6);
    $metal = [
        'gold' => ['#fff3c4', '#e8b84a', '#9a6b14'],
        'silver' => ['#ffffff', '#c9ced8', '#6b7280'],
        'blue' => ['#fff3c4', '#e8b84a', '#9a6b14'],
    ][$variant] ?? ['#fff3c4', '#e8b84a', '#9a6b14'];
    $face = $variant === 'blue' ? ['#2b4fa3', '#0c1a45'] : ['#1a2a5c', '#070b1a'];
    $ribbon = $variant === 'silver' ? ['#eef0f4', '#9aa1ad'] : ['#f6d675', '#c08a1e'];
    $lines = preg_split('/\s+/', strtoupper(trim($label)));
    $lines = count($lines) > 1 ? [$lines[0], implode(' ', array_slice($lines, 1))] : $lines;

    // Laurel leaves along each side of the ring.
    $leaves = [];
    foreach (range(0, 8) as $i) {
        $a = deg2rad(118 + $i * 15);
        foreach ([1, -1] as $side) {
            $x = 60 + $side * -cos($a) * 40;
            $y = 56 + sin($a) * -40;
            $rot = $side * (90 - (118 + $i * 15)) + ($side === 1 ? 180 : 0) - $side * 25;
            $leaves[] = [round($x, 1), round($y, 1), round($rot)];
        }
    }
@endphp

<svg viewBox="0 0 120 120" role="img" aria-label="{{ $label }} badge" {{ $attributes->merge(['class' => 'drop-shadow-[0_6px_18px_rgba(232,184,74,0.25)]']) }}>
    <defs>
        <linearGradient id="{{ $id }}-metal" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="{{ $metal[0] }}" />
            <stop offset=".45" stop-color="{{ $metal[1] }}" />
            <stop offset="1" stop-color="{{ $metal[2] }}" />
        </linearGradient>
        <radialGradient id="{{ $id }}-face" cx=".5" cy=".35" r=".7">
            <stop offset="0" stop-color="{{ $face[0] }}" />
            <stop offset="1" stop-color="{{ $face[1] }}" />
        </radialGradient>
        <linearGradient id="{{ $id }}-ribbon" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="{{ $ribbon[0] }}" />
            <stop offset="1" stop-color="{{ $ribbon[1] }}" />
        </linearGradient>
    </defs>

    <circle cx="60" cy="56" r="54" fill="url(#{{ $id }}-metal)" />
    <circle cx="60" cy="56" r="47" fill="url(#{{ $id }}-face)" stroke="{{ $metal[2] }}" stroke-width="1.5" />

    @foreach ($leaves as [$x, $y, $rot])
        <ellipse cx="{{ $x }}" cy="{{ $y }}" rx="2.6" ry="6" transform="rotate({{ $rot }} {{ $x }} {{ $y }})" fill="url(#{{ $id }}-metal)" />
    @endforeach

    {{-- Star --}}
    <polygon points="60,24 66.5,40 83,40 69.5,50 74.5,66 60,56.5 45.5,66 50.5,50 37,40 53.5,40" fill="url(#{{ $id }}-metal)" stroke="{{ $metal[2] }}" stroke-width=".8" />

    {{-- Ribbon --}}
    <path d="M4 74 L16 70 L16 98 L4 102 L10 88 Z" fill="{{ $ribbon[1] }}" />
    <path d="M116 74 L104 70 L104 98 L116 102 L110 88 Z" fill="{{ $ribbon[1] }}" />
    <path d="M12 70 Q60 62 108 70 L108 {{ count($lines) > 1 ? 100 : 92 }} Q60 {{ count($lines) > 1 ? 92 : 84 }} 12 {{ count($lines) > 1 ? 100 : 92 }} Z" fill="url(#{{ $id }}-ribbon)" stroke="{{ $metal[2] }}" stroke-width="1" />
    @foreach ($lines as $i => $line)
        <text x="60" y="{{ (count($lines) > 1 ? 80 : 83) + $i * 12 }}" text-anchor="middle" font-family="ui-sans-serif, system-ui, sans-serif" font-weight="800" font-size="{{ strlen($line) > 9 ? 9 : 10.5 }}" letter-spacing=".5" fill="#0c1a45">{{ $line }}</text>
    @endforeach
</svg>
