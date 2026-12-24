@php
    $rcState = in_array(($state ?? 'idle'), ['idle', 'live', 'alert'], true) ? $state : 'idle';
    $rcUid = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($uid ?? 'core'));
    $rcUid = $rcUid !== '' ? $rcUid : 'core';
    $rcMini = ! empty($mini);

    $ticks = [];
    if (! $rcMini) {
        for ($i = 0; $i < 48; $i++) {
            $a = deg2rad($i * 7.5 - 90);
            $major = ($i % 6) === 0;
            $ticks[] = [
                'x1' => round(120 + cos($a) * 98.5, 2),
                'y1' => round(120 + sin($a) * 98.5, 2),
                'x2' => round(120 + cos($a) * ($major ? 93.2 : 96.2), 2),
                'y2' => round(120 + sin($a) * ($major ? 93.2 : 96.2), 2),
                'major' => $major,
            ];
        }
    }

    $hexPoints = [];
    for ($i = 0; $i < 6; $i++) {
        $a = deg2rad(60 * $i + 30);
        $hexPoints[] = round(120 + cos($a) * 60, 2).','.round(120 + sin($a) * 60, 2);
    }
    $hex = implode(' ', $hexPoints);
@endphp
<svg class="rc rc--{{ $rcState }}{{ $rcMini ? ' rc--mini' : '' }}" viewBox="0 0 240 240" aria-hidden="true" focusable="false">
    <defs>
        <radialGradient id="rcHalo-{{ $rcUid }}" cx="0.5" cy="0.5" r="0.5">
            <stop offset="0" stop-color="#22D3EE" stop-opacity="0.30"/>
            <stop offset="0.55" stop-color="#22D3EE" stop-opacity="0.10"/>
            <stop offset="1" stop-color="#22D3EE" stop-opacity="0"/>
        </radialGradient>
        <linearGradient id="rcSteel-{{ $rcUid }}" x1="0.1" y1="0" x2="0.9" y2="1">
            <stop offset="0" stop-color="#2E5E7D"/>
            <stop offset="0.42" stop-color="#12314A"/>
            <stop offset="1" stop-color="#05121F"/>
        </linearGradient>
        <linearGradient id="rcFace-{{ $rcUid }}" x1="0.5" y1="0" x2="0.5" y2="1">
            <stop offset="0" stop-color="#0E2439"/>
            <stop offset="1" stop-color="#040E1A"/>
        </linearGradient>
        <linearGradient id="rcRim-{{ $rcUid }}" x1="0" y1="0" x2="1" y2="1">
            <stop offset="0" stop-color="#C9F6FF" stop-opacity="0.85"/>
            <stop offset="0.35" stop-color="#38B7D6" stop-opacity="0.18"/>
            <stop offset="0.7" stop-color="#16415C" stop-opacity="0.35"/>
            <stop offset="1" stop-color="#7DE9FB" stop-opacity="0.60"/>
        </linearGradient>
        <radialGradient id="rcLens-{{ $rcUid }}" cx="0.4" cy="0.32" r="0.78">
            <stop offset="0" stop-color="#E0FAFF"/>
            <stop offset="0.3" stop-color="#7DE9FB"/>
            <stop offset="0.62" stop-color="#0EA5C4"/>
            <stop offset="1" stop-color="#04121F"/>
        </radialGradient>
        <linearGradient id="rcScan-{{ $rcUid }}" x1="0" y1="0" x2="0" y2="1">
            <stop offset="0" stop-color="#67E8F9" stop-opacity="0"/>
            <stop offset="0.5" stop-color="#BDF4FF" stop-opacity="0.35"/>
            <stop offset="1" stop-color="#67E8F9" stop-opacity="0"/>
        </linearGradient>
        <filter id="rcBlur-{{ $rcUid }}" x="-60%" y="-60%" width="220%" height="220%">
            <feGaussianBlur stdDeviation="3.2"/>
        </filter>
        <clipPath id="rcHeadClip-{{ $rcUid }}">
            <rect x="74" y="90" width="92" height="64" rx="21"/>
        </clipPath>
    </defs>

    {{-- ambient halo --}}
    <circle class="rc-halo" cx="120" cy="120" r="112" fill="url(#rcHalo-{{ $rcUid }})"/>

    {{-- outer rims --}}
    <circle class="rc-rim" cx="120" cy="120" r="104" stroke-width="1.3"/>
    <circle class="rc-rim-dim" cx="120" cy="120" r="108.5" stroke-width="0.7" stroke-dasharray="1.5 7"/>

    @unless ($rcMini)
        {{-- 48-tick instrument ring (rotates slowly) --}}
        <g class="rc-spin-slow">
            @foreach ($ticks as $tick)
                <line class="rc-tick{{ $tick['major'] ? ' rc-tick--major' : '' }}"
                      x1="{{ $tick['x1'] }}" y1="{{ $tick['y1'] }}"
                      x2="{{ $tick['x2'] }}" y2="{{ $tick['y2'] }}"/>
            @endforeach
        </g>
    @endunless

    {{-- counter-rotating arc sets --}}
    <g class="rc-spin">
        <circle class="rc-arc" cx="120" cy="120" r="86" pathLength="360"
                stroke-dasharray="54 66" stroke-width="3.2" stroke-linecap="round"/>
    </g>
    <g class="rc-spin-rev">
        <circle class="rc-arc rc-arc--soft" cx="120" cy="120" r="74" pathLength="360"
                stroke-dasharray="84 96" stroke-width="1.6" stroke-linecap="round"/>
    </g>

    @unless ($rcMini)
        {{-- inner hex frame --}}
        <polygon class="rc-hex" points="{{ $hex }}" stroke-width="1.2"/>

        {{-- glass specular glint on the outer ring --}}
        <path class="rc-glint" d="M 26 85.8 A 100 100 0 0 1 102.6 21.5" stroke-width="3" stroke-linecap="round"/>
    @endunless

    {{-- robot head unit --}}
    <g class="rc-head">
        <line class="rc-antenna" x1="120" y1="90" x2="120" y2="72" stroke-width="2" stroke-linecap="round"/>
        <circle class="rc-antenna-halo" cx="120" cy="68.5" r="7" filter="url(#rcBlur-{{ $rcUid }})"/>
        <circle class="rc-antenna-tip" cx="120" cy="68.5" r="3.4"/>

        {{-- ear nodes --}}
        <rect x="61" y="104" width="12" height="30" rx="5" fill="url(#rcSteel-{{ $rcUid }})" stroke="url(#rcRim-{{ $rcUid }})" stroke-width="1.1"/>
        <rect x="167" y="104" width="12" height="30" rx="5" fill="url(#rcSteel-{{ $rcUid }})" stroke="url(#rcRim-{{ $rcUid }})" stroke-width="1.1"/>
        <circle class="rc-led" cx="67" cy="119" r="2"/>
        <circle class="rc-led" cx="173" cy="119" r="2"/>

        {{-- head shell + inset face plate --}}
        <rect x="74" y="90" width="92" height="64" rx="21" fill="url(#rcSteel-{{ $rcUid }})" stroke="url(#rcRim-{{ $rcUid }})" stroke-width="1.6"/>
        <rect x="80" y="96" width="80" height="52" rx="16" fill="url(#rcFace-{{ $rcUid }})" stroke="rgba(34,211,238,0.25)" stroke-width="1"/>
        <circle class="rc-rivet" cx="87" cy="101.5" r="1.1"/>
        <circle class="rc-rivet" cx="153" cy="101.5" r="1.1"/>
        <path class="rc-gloss" d="M 88 103.5 Q 120 93 152 103.5" stroke-width="1.8"/>

        {{-- eyes: socket, lens, pupil, bloom, highlight --}}
        <g class="rc-eyes">
            <ellipse class="rc-socket" cx="101" cy="119" rx="12.6" ry="9.6"/>
            <circle class="rc-iris" cx="101" cy="119" r="7" fill="url(#rcLens-{{ $rcUid }})"/>
            <circle class="rc-pupil" cx="101" cy="119" r="2.9"/>
            <circle class="rc-eye-glow" cx="101" cy="119" r="10.5" filter="url(#rcBlur-{{ $rcUid }})"/>
            <ellipse class="rc-hi" cx="98.4" cy="116" rx="1.9" ry="1.3"/>

            <ellipse class="rc-socket" cx="139" cy="119" rx="12.6" ry="9.6"/>
            <circle class="rc-iris" cx="139" cy="119" r="7" fill="url(#rcLens-{{ $rcUid }})"/>
            <circle class="rc-pupil" cx="139" cy="119" r="2.9"/>
            <circle class="rc-eye-glow" cx="139" cy="119" r="10.5" filter="url(#rcBlur-{{ $rcUid }})"/>
            <ellipse class="rc-hi" cx="136.4" cy="116" rx="1.9" ry="1.3"/>
        </g>

        {{-- grille --}}
        <line class="rc-grille" x1="106" y1="140.5" x2="114" y2="140.5"/>
        <line class="rc-grille" x1="116.5" y1="140.5" x2="123.5" y2="140.5"/>
        <line class="rc-grille" x1="126" y1="140.5" x2="134" y2="140.5"/>

        @unless ($rcMini)
            {{-- face scan beam, clipped to the head shell --}}
            <g clip-path="url(#rcHeadClip-{{ $rcUid }})">
                <rect class="rc-scanline" x="76" y="0" width="88" height="12" fill="url(#rcScan-{{ $rcUid }})"/>
            </g>
        @endunless

        {{-- neck base with status bar --}}
        <path class="rc-neck" d="M105 154 L135 154 L140.5 168 L99.5 168 Z" fill="url(#rcSteel-{{ $rcUid }})" stroke="url(#rcRim-{{ $rcUid }})" stroke-width="1.1" stroke-linejoin="round"/>
        <rect x="107" y="159.4" width="26" height="3.4" rx="1.7" fill="#04101C" stroke="rgba(34,211,238,0.22)" stroke-width="0.7"/>
        <rect class="rc-ledbar" x="109.5" y="160.6" width="21" height="1" rx="0.5"/>
    </g>
</svg>
