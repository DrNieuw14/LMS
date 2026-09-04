@props(['type'])

<svg viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg" class="w-full h-full" fill="none">
    @switch($type)
        @case('car')
            <rect x="8" y="30" width="48" height="14" rx="4" fill="#2563eb"/>
            <path d="M16 30 L21 18 H43 L48 30 Z" fill="#2563eb"/>
            <rect x="23" y="21" width="8" height="7" rx="1" fill="#bfdbfe"/>
            <rect x="33" y="21" width="8" height="7" rx="1" fill="#bfdbfe"/>
            <circle cx="19" cy="45" r="6" fill="#1e293b"/>
            <circle cx="19" cy="45" r="2.5" fill="#94a3b8"/>
            <circle cx="45" cy="45" r="6" fill="#1e293b"/>
            <circle cx="45" cy="45" r="2.5" fill="#94a3b8"/>
            @break

        @case('bus')
            <rect x="10" y="12" width="44" height="30" rx="4" fill="#f59e0b"/>
            <rect x="15" y="17" width="9" height="8" rx="1" fill="#fef3c7"/>
            <rect x="27" y="17" width="9" height="8" rx="1" fill="#fef3c7"/>
            <rect x="39" y="17" width="9" height="8" rx="1" fill="#fef3c7"/>
            <rect x="15" y="30" width="34" height="4" rx="1" fill="#fde68a"/>
            <circle cx="19" cy="45" r="6" fill="#1e293b"/>
            <circle cx="19" cy="45" r="2.5" fill="#94a3b8"/>
            <circle cx="45" cy="45" r="6" fill="#1e293b"/>
            <circle cx="45" cy="45" r="2.5" fill="#94a3b8"/>
            @break

        @case('bicycle')
            <circle cx="16" cy="44" r="10" stroke="#334155" stroke-width="3"/>
            <circle cx="48" cy="44" r="10" stroke="#334155" stroke-width="3"/>
            <path d="M16 44 L28 22 H40 M16 44 L34 30 L48 44 M28 22 L34 30" stroke="#dc2626" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <circle cx="28" cy="22" r="2.5" fill="#dc2626"/>
            @break

        @case('motorcycle')
            <circle cx="15" cy="44" r="9" stroke="#334155" stroke-width="3"/>
            <circle cx="47" cy="44" r="9" stroke="#334155" stroke-width="3"/>
            <path d="M15 44 L26 30 H38 L47 44 M26 30 L20 22 H14" stroke="#16a34a" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"/>
            <rect x="30" y="24" width="10" height="6" rx="2" fill="#16a34a"/>
            @break

        @case('airplane')
            <path d="M28 8 L32 8 L36 30 L54 38 L54 42 L36 38 L34 52 L40 56 L40 59 L32 57 L24 59 L24 56 L30 52 L28 38 L10 42 L10 38 L28 30 Z" fill="#0891b2"/>
            @break

        @case('boat')
            <path d="M10 40 H54 L47 52 H17 Z" fill="#0284c7"/>
            <rect x="30" y="14" width="3" height="26" fill="#78350f"/>
            <path d="M33 16 L47 36 L33 36 Z" fill="#e2e8f0"/>
            <path d="M8 52 Q16 48 24 52 T40 52 T56 52" stroke="#38bdf8" stroke-width="3" fill="none" stroke-linecap="round"/>
            @break

        @case('train')
            <rect x="12" y="14" width="40" height="28" rx="6" fill="#7c3aed"/>
            <rect x="17" y="20" width="10" height="9" rx="1" fill="#ede9fe"/>
            <rect x="31" y="20" width="10" height="9" rx="1" fill="#ede9fe"/>
            <rect x="12" y="34" width="40" height="4" fill="#5b21b6"/>
            <circle cx="20" cy="46" r="5" fill="#1e293b"/>
            <circle cx="32" cy="46" r="5" fill="#1e293b"/>
            <circle cx="44" cy="46" r="5" fill="#1e293b"/>
            @break
    @endswitch
</svg>
