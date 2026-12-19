@props(['part'])

@php
    $accent = '#ea580c';
    $muted = '#94a3b8';
    $outline = '#64748b';
    $fill = '#e2e8f0';
    $template = \App\Models\CarInspection::diagramTemplate($part);
    $is = fn (string ...$keys) => in_array($part, $keys, true);
@endphp

<span {{ $attributes->merge(['class' => 'part-diagram', 'aria-hidden' => 'true']) }}>
@if($template === 'exterior')
    {{-- Top-down car: front at top. يمين = right side of SVG, شمال = left side of SVG --}}
    <svg viewBox="0 0 72 120" width="64" height="96" xmlns="http://www.w3.org/2000/svg" role="img">
        <title>مخطط العربية من فوق</title>
        {{-- Body outline --}}
        <path d="M18 18 C22 8,50 8,54 18 L58 38 L58 78 L54 102 C50 112,22 112,18 102 L14 78 L14 38 Z"
              fill="{{ $fill }}" stroke="{{ $outline }}" stroke-width="1.5"/>
        {{-- Windshield / rear glass guides --}}
        <rect x="22" y="40" width="28" height="12" rx="2" fill="none" stroke="{{ $muted }}" stroke-width="1"/>
        <rect x="22" y="68" width="28" height="10" rx="2" fill="none" stroke="{{ $muted }}" stroke-width="1"/>

        {{-- Front bumper --}}
        <rect x="20" y="8" width="32" height="8" rx="3"
              fill="{{ $is('front_bumper') ? $accent : $muted }}" opacity="{{ $is('front_bumper') ? '1' : '0.35' }}"/>
        {{-- Hood --}}
        <path d="M20 18 L52 18 L54 36 L18 36 Z"
              fill="{{ $is('hood') ? $accent : 'transparent' }}"
              stroke="{{ $is('hood') ? $accent : $muted }}" stroke-width="1.2"
              opacity="{{ $is('hood') ? '1' : '0.5' }}"/>
        {{-- Roof --}}
        <rect x="22" y="52" width="28" height="16" rx="2"
              fill="{{ $is('roof') ? $accent : 'transparent' }}"
              stroke="{{ $is('roof') ? $accent : $muted }}" stroke-width="1.2"
              opacity="{{ $is('roof') ? '1' : '0.45' }}"/>
        {{-- Trunk lid (exterior) --}}
        <path d="M18 84 L54 84 L52 102 L20 102 Z"
              fill="{{ $is('trunk') ? $accent : 'transparent' }}"
              stroke="{{ $is('trunk') ? $accent : $muted }}" stroke-width="1.2"
              opacity="{{ $is('trunk') ? '1' : '0.5' }}"/>
        {{-- Rear bumper --}}
        <rect x="20" y="104" width="32" height="8" rx="3"
              fill="{{ $is('rear_bumper') ? $accent : $muted }}" opacity="{{ $is('rear_bumper') ? '1' : '0.35' }}"/>

        {{-- Right side (يمين) — right of SVG --}}
        <path d="M54 18 L58 38 L58 48 L52 48 L50 36 Z"
              fill="{{ $is('front_fender_right') ? $accent : 'transparent' }}"
              stroke="{{ $is('front_fender_right') ? $accent : $muted }}" stroke-width="1.1"/>
        <rect x="52" y="48" width="7" height="16" rx="1"
              fill="{{ $is('front_door_right') ? $accent : 'transparent' }}"
              stroke="{{ $is('front_door_right') ? $accent : $muted }}" stroke-width="1.1"/>
        <rect x="52" y="64" width="7" height="14" rx="1"
              fill="{{ $is('rear_door_right') ? $accent : 'transparent' }}"
              stroke="{{ $is('rear_door_right') ? $accent : $muted }}" stroke-width="1.1"/>
        <path d="M52 78 L58 78 L58 98 L52 102 Z"
              fill="{{ $is('rear_fender_right') ? $accent : 'transparent' }}"
              stroke="{{ $is('rear_fender_right') ? $accent : $muted }}" stroke-width="1.1"/>

        {{-- Left side (شمال) — left of SVG --}}
        <path d="M18 18 L14 38 L14 48 L20 48 L22 36 Z"
              fill="{{ $is('front_fender_left') ? $accent : 'transparent' }}"
              stroke="{{ $is('front_fender_left') ? $accent : $muted }}" stroke-width="1.1"/>
        <rect x="13" y="48" width="7" height="16" rx="1"
              fill="{{ $is('front_door_left') ? $accent : 'transparent' }}"
              stroke="{{ $is('front_door_left') ? $accent : $muted }}" stroke-width="1.1"/>
        <rect x="13" y="64" width="7" height="14" rx="1"
              fill="{{ $is('rear_door_left') ? $accent : 'transparent' }}"
              stroke="{{ $is('rear_door_left') ? $accent : $muted }}" stroke-width="1.1"/>
        <path d="M20 78 L14 78 L14 98 L20 102 Z"
              fill="{{ $is('rear_fender_left') ? $accent : 'transparent' }}"
              stroke="{{ $is('rear_fender_left') ? $accent : $muted }}" stroke-width="1.1"/>

        <text x="36" y="6" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">أمام</text>
        <text x="68" y="62" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">يمين</text>
        <text x="4" y="62" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">شمال</text>
    </svg>

@elseif($template === 'pillars')
    {{-- Side silhouette with pillars + sill; mirrored cue for يمين/شمال --}}
    <svg viewBox="0 0 96 56" width="72" height="42" xmlns="http://www.w3.org/2000/svg" role="img">
        <title>مخطط القوايم والعتب</title>
        @php
            $right = str_ends_with($part, '_right');
            $flip = $right ? '' : 'scale(-1,1) translate(-96,0)';
        @endphp
        <g transform="{{ $flip }}">
            {{-- Car side outline --}}
            <path d="M8 40 L14 28 L28 18 L55 16 L78 22 L90 34 L90 42 L8 42 Z"
                  fill="{{ $fill }}" stroke="{{ $outline }}" stroke-width="1.4"/>
            {{-- Windows --}}
            <path d="M30 20 L52 19 L52 30 L30 30 Z" fill="#f8fafc" stroke="{{ $muted }}" stroke-width="1"/>
            <path d="M54 19 L74 24 L74 32 L54 30 Z" fill="#f8fafc" stroke="{{ $muted }}" stroke-width="1"/>
            {{-- A pillar (front) --}}
            <path d="M28 18 L32 18 L34 40 L28 40 Z"
                  fill="{{ $is('front_pillar_right','front_pillar_left') ? $accent : $muted }}"
                  opacity="{{ $is('front_pillar_right','front_pillar_left') ? '1' : '0.35' }}"/>
            {{-- B pillar (middle) --}}
            <rect x="51" y="16" width="5" height="24"
                  fill="{{ $is('middle_pillar_right','middle_pillar_left') ? $accent : $muted }}"
                  opacity="{{ $is('middle_pillar_right','middle_pillar_left') ? '1' : '0.35' }}"/>
            {{-- C pillar (rear) --}}
            <path d="M74 22 L80 24 L82 40 L74 40 Z"
                  fill="{{ $is('rear_pillar_right','rear_pillar_left') ? $accent : $muted }}"
                  opacity="{{ $is('rear_pillar_right','rear_pillar_left') ? '1' : '0.35' }}"/>
            {{-- Sill / rocker --}}
            <rect x="28" y="40" width="52" height="5" rx="1"
                  fill="{{ $is('sill_right','sill_left') ? $accent : $muted }}"
                  opacity="{{ $is('sill_right','sill_left') ? '1' : '0.35' }}"/>
        </g>
        <text x="48" y="54" text-anchor="middle" font-size="7" fill="{{ $outline }}" font-family="Cairo,sans-serif">
            {{ $right ? 'يمين' : 'شمال' }}
        </text>
    </svg>

@elseif($template === 'engine_bay')
    {{-- Engine bay looking from above, front at top --}}
    <svg viewBox="0 0 80 70" width="68" height="58" xmlns="http://www.w3.org/2000/svg" role="img">
        <title>صورة الحوض</title>
        <rect x="8" y="6" width="64" height="58" rx="4" fill="{{ $fill }}" stroke="{{ $outline }}" stroke-width="1.5"/>
        {{-- Radiator support / ستارة الحوض (front) --}}
        <rect x="14" y="8" width="52" height="10" rx="2"
              fill="{{ $is('radiator_support') ? $accent : $muted }}"
              opacity="{{ $is('radiator_support') ? '1' : '0.35' }}"/>
        {{-- Chassis rails --}}
        <rect x="18" y="20" width="8" height="38" rx="1"
              fill="{{ $is('chassis_rail_left') ? $accent : $muted }}"
              opacity="{{ $is('chassis_rail_left') ? '1' : '0.35' }}"/>
        <rect x="54" y="20" width="8" height="38" rx="1"
              fill="{{ $is('chassis_rail_right') ? $accent : $muted }}"
              opacity="{{ $is('chassis_rail_right') ? '1' : '0.35' }}"/>
        {{-- Fender aprons / كرتيرة --}}
        <path d="M8 18 L16 18 L16 58 L8 54 Z"
              fill="{{ $is('apron_left') ? $accent : $muted }}"
              opacity="{{ $is('apron_left') ? '1' : '0.35' }}"/>
        <path d="M72 18 L64 18 L64 58 L72 54 Z"
              fill="{{ $is('apron_right') ? $accent : $muted }}"
              opacity="{{ $is('apron_right') ? '1' : '0.35' }}"/>
        {{-- Engine block hint --}}
        <rect x="30" y="28" width="20" height="22" rx="2" fill="#cbd5e1" stroke="{{ $muted }}" stroke-width="1"/>
        <text x="40" y="5" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">أمام</text>
        <text x="76" y="40" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">يمين</text>
        <text x="4" y="40" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">شمال</text>
    </svg>

@else
    {{-- Open trunk from above, rear of car toward bottom of SVG (opening toward viewer) --}}
    <svg viewBox="0 0 80 70" width="68" height="58" xmlns="http://www.w3.org/2000/svg" role="img">
        <title>صورة الشنطة من الداخل</title>
        <path d="M12 8 L68 8 L74 58 L6 58 Z" fill="{{ $fill }}" stroke="{{ $outline }}" stroke-width="1.5"/>
        {{-- Rear apron / ستارة الشنطة --}}
        <rect x="14" y="10" width="52" height="10" rx="2"
              fill="{{ $is('trunk_curtain') ? $accent : $muted }}"
              opacity="{{ $is('trunk_curtain') ? '1' : '0.35' }}"/>
        {{-- Spare tire well / حلة --}}
        <circle cx="40" cy="42" r="12"
                fill="{{ $is('trunk_well') ? $accent : '#cbd5e1' }}"
                stroke="{{ $is('trunk_well') ? $accent : $muted }}" stroke-width="1.5"
                opacity="{{ $is('trunk_well') ? '1' : '0.7' }}"/>
        <circle cx="40" cy="42" r="4" fill="{{ $is('trunk_well') ? '#fff7ed' : '#f8fafc' }}"/>
        {{-- Rest of inner trunk --}}
        <path d="M14 22 L66 22 L70 56 L10 56 Z"
              fill="{{ $is('trunk_inner_rest') ? $accent : 'transparent' }}"
              stroke="{{ $is('trunk_inner_rest') ? $accent : 'transparent' }}"
              stroke-width="1.5" opacity="0.45"/>
        @if($is('trunk_inner_rest'))
            <path d="M14 22 L66 22 L70 56 L10 56 Z" fill="{{ $accent }}" opacity="0.35"/>
            <circle cx="40" cy="42" r="12" fill="{{ $fill }}" stroke="{{ $muted }}" stroke-width="1"/>
            <circle cx="40" cy="42" r="4" fill="#f8fafc"/>
        @endif
        <text x="40" y="66" text-anchor="middle" font-size="5" fill="{{ $outline }}" font-family="Cairo,sans-serif">خلف</text>
    </svg>
@endif
</span>
