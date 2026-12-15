@props([
    'name',
    'class' => 'w-4 h-4 shrink-0',
])

@php
    $strokeAttrs = 'fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" viewBox="0 0 24 24" aria-hidden="true"';
@endphp

@switch($name)
    @case('alert-triangle')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M10.29 3.86 1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0Z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        @break

    @case('ban')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="12" cy="12" r="10"/>
            <line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/>
        </svg>
        @break

    @case('construction')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M14.7 6.3a1 1 0 0 0 0 1.4l1.6 1.6a1 1 0 0 0 1.4 0l3.77-3.77a6 6 0 0 1-7.94 7.94l-6.91 6.91a2.12 2.12 0 0 1-3-3l6.91-6.91a6 6 0 0 1 7.94-7.94l-3.76 3.76Z"/>
        </svg>
        @break

    @case('megaphone')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="m3 11 18-5v12L3 14v-3Z"/>
            <path d="M11.6 16.8a3 3 0 1 1-5.8-1.6"/>
        </svg>
        @break

    @case('pencil')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/>
            <path d="m15 5 4 4"/>
        </svg>
        @break

    @case('palette')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="13.5" cy="6.5" r="1.2" fill="currentColor" stroke="none"/>
            <circle cx="17.5" cy="10.5" r="1.2" fill="currentColor" stroke="none"/>
            <circle cx="8.5" cy="7.5" r="1.2" fill="currentColor" stroke="none"/>
            <circle cx="6.5" cy="12.5" r="1.2" fill="currentColor" stroke="none"/>
            <path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2Z"/>
        </svg>
        @break

    @case('bolt')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>
        </svg>
        @break

    @case('scale')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="m16 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/>
            <path d="m2 16 3-8 3 8c-.87.65-1.92 1-3 1s-2.13-.35-3-1Z"/>
            <path d="M7 21h10"/>
            <path d="M12 3v18"/>
            <path d="M3 7h2c2 0 5-1 7-2 2 1 5 2 7 2h2"/>
        </svg>
        @break

    @case('refresh')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M3 12a9 9 0 0 1 9-9 9.75 9.75 0 0 1 6.74 2.74L21 8"/>
            <path d="M21 3v5h-5"/>
            <path d="M21 12a9 9 0 0 1-9 9 9.75 9.75 0 0 1-6.74-2.74L3 16"/>
            <path d="M8 16H3v5"/>
        </svg>
        @break

    @case('install')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <rect x="5" y="2" width="14" height="20" rx="2" ry="2"/>
            <line x1="12" y1="18" x2="12.01" y2="18"/>
            <path d="M12 7v6"/>
            <path d="m9.5 10.5 2.5 2.5 2.5-2.5"/>
        </svg>
        @break

    @case('rocket')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M4.5 16.5c-1.5 1.26-2 5-2 5s3.74-.5 5-2c.71-.84.7-2.13-.09-2.91a2.18 2.18 0 0 0-2.91-.09Z"/>
            <path d="m12 15-3-3a22 22 0 0 1 2-3.95A12.88 12.88 0 0 1 22 2c0 2.72-.78 7.5-6 11a22.35 22.35 0 0 1-4 2Z"/>
            <path d="M9 12H4s.55-3.03 2-4c1.62-1.08 5 0 5 0"/>
            <path d="M12 15v5s3.03-.55 4-2c1.08-1.62 0-5 0-5"/>
        </svg>
        @break

    @case('lock')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
        </svg>
        @break

    @case('globe')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="12" cy="12" r="10"/>
            <line x1="2" y1="12" x2="22" y2="12"/>
            <path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10Z"/>
        </svg>
        @break

    @case('shuffle')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <polyline points="16 3 21 3 21 8"/>
            <line x1="4" y1="20" x2="21" y2="3"/>
            <polyline points="21 16 21 21 16 21"/>
            <line x1="15" y1="15" x2="21" y2="21"/>
            <line x1="4" y1="4" x2="9" y2="9"/>
        </svg>
        @break

    @case('smile')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="12" cy="12" r="10"/>
            <path d="M8 14s1.5 2 4 2 4-2 4-2"/>
            <line x1="9" y1="9" x2="9.01" y2="9"/>
            <line x1="15" y1="9" x2="15.01" y2="9"/>
        </svg>
        @break

    @case('target')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="12" cy="12" r="10"/>
            <circle cx="12" cy="12" r="6"/>
            <circle cx="12" cy="12" r="2"/>
        </svg>
        @break

    @case('flame')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.294 1-3a2.5 2.5 0 0 0 2.5 2.5Z"/>
        </svg>
        @break

    @case('mic')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M12 2a3 3 0 0 0-3 3v7a3 3 0 0 0 6 0V5a3 3 0 0 0-3-3Z"/>
            <path d="M19 10v2a7 7 0 0 1-14 0v-2"/>
            <line x1="12" y1="19" x2="12" y2="22"/>
        </svg>
        @break

    @case('volume-on')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <polygon points="11 5 6 9 2 9 2 15 6 15 11 19 11 5"/>
            <path d="M15.54 8.46a5 5 0 0 1 0 7.07"/>
            <path d="M19.07 4.93a10 10 0 0 1 0 14.14"/>
        </svg>
        @break

    @case('bell')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"/>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
        </svg>
        @break

    @case('bell-off')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M13.73 21a2 2 0 0 1-3.46 0"/>
            <path d="M18.63 13A17.89 17.89 0 0 1 18 8"/>
            <path d="M6.26 6.26A5.86 5.86 0 0 0 6 8c0 7-3 9-3 9h14"/>
            <path d="M18 8a6 6 0 0 0-9.33-5"/>
            <line x1="2" y1="2" x2="22" y2="22"/>
        </svg>
        @break

    @case('trophy')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
            <path d="M4 22h16"/>
            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
        </svg>
        @break

    @case('crown')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7Zm3 16h14"/>
        </svg>
        @break

    @case('crown-solid')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" aria-hidden="true">
            <path d="m2 4 3 12h14l3-12-6 7-4-7-4 7-6-7Z" fill="#ffeb3b" stroke="#1e1e1e" stroke-width="2" stroke-linejoin="round"/>
            <line x1="5" y1="20" x2="19" y2="20" stroke="#1e1e1e" stroke-width="2.4" stroke-linecap="round"/>
        </svg>
        @break

    @case('home')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2Z"/>
            <polyline points="9 22 9 12 15 12 15 22"/>
        </svg>
        @break

    @case('clipboard-list')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <rect x="8" y="2" width="8" height="4" rx="1" ry="1"/>
            <path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/>
            <path d="M12 11h4"/>
            <path d="M12 16h4"/>
            <path d="M8 11h.01"/>
            <path d="M8 16h.01"/>
        </svg>
        @break

    @case('star')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
        </svg>
        @break

    @case('star-solid')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" aria-hidden="true">
            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2" fill="currentColor" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
        </svg>
        @break

    @case('award')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="12" cy="8" r="6"/>
            <path d="M15.477 12.89 17 22l-5-3-5 3 1.523-9.11"/>
        </svg>
        @break

    @case('sparkles')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"/>
            <path d="M5 3v4"/>
            <path d="M19 17v4"/>
            <path d="M3 5h4"/>
            <path d="M17 19h4"/>
        </svg>
        @break

    @case('check-circle')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/>
            <polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        @break

    @case('help-circle')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <circle cx="12" cy="12" r="10"/>
            <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
        </svg>
        @break

    @case('external-link')
        <svg {{ $attributes->merge(['class' => $class]) }} {!! $strokeAttrs !!}>
            <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
            <polyline points="15 3 21 3 21 9"/>
            <line x1="10" y1="14" x2="21" y2="3"/>
        </svg>
        @break

    @case('play')
        <svg {{ $attributes->merge(['class' => $class]) }} viewBox="0 0 24 24" aria-hidden="true">
            <polygon points="6 3 20 12 6 21 6 3" fill="currentColor" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>
        </svg>
        @break
@endswitch
