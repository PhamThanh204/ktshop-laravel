@php
    $key = mb_strtolower(trim((string) ($slug ?? '')));
    $tenHienThi = $ten ?? ucfirst($key);
@endphp

@switch($key)
    @case('apple')
        <svg class="brand-logo-svg" viewBox="0 0 118 32" fill="none" aria-label="Apple">
            <path d="M27.6 16.5c0-2.7 2.2-4 2.3-4.1-1.3-1.8-3.2-2.1-3.9-2.1-1.6-.2-3.2 1-4.1 1-.8 0-2.1-1-3.5-.9-1.8 0-3.5 1.1-4.4 2.7-1.9 3.2-.5 8 1.3 10.6.9 1.3 2 2.7 3.3 2.6 1.3-.1 1.9-.9 3.5-.9 1.6 0 2.1.9 3.5.8 1.5 0 2.4-1.3 3.2-2.6 1-1.5 1.4-2.9 1.5-3-.1 0-2.7-1-2.7-4.1zM24.9 8.4c.7-.9 1.2-2.1 1.1-3.4-1.1.1-2.4.7-3.1 1.6-.7.8-1.3 2.1-1.1 3.3 1.2.1 2.4-.6 3.1-1.5z" fill="#102A43"/>
            <text x="38" y="22.5" font-family="'Be Vietnam Pro', -apple-system, sans-serif" font-size="18" font-weight="700" fill="#102A43" letter-spacing="-0.02em">Apple</text>
        </svg>
        @break

    @case('samsung')
        <svg class="brand-logo-svg" viewBox="0 0 130 32" fill="none" aria-label="Samsung">
            <rect x="4" y="3" width="122" height="26" rx="13" fill="#1428A0"/>
            <text x="65" y="21" text-anchor="middle" font-family="'Be Vietnam Pro', Arial, sans-serif" font-size="13.5" font-weight="800" fill="#FFFFFF" letter-spacing="0.14em">SAMSUNG</text>
        </svg>
        @break

    @case('xiaomi')
        <svg class="brand-logo-svg" viewBox="0 0 120 32" fill="none" aria-label="Xiaomi">
            <rect x="6" y="4" width="24" height="24" rx="7" fill="#FF6900"/>
            <path d="M11.6 21v-8.4h6.1c1.4 0 2.2.8 2.2 2.2V21h-2.1v-5.6c0-.5-.3-.7-.7-.7h-3.4V21h-2.1zm3.3 0v-4.4h2V21h-2zm6.5 0v-8.4h2.1V21h-2.1z" fill="#FFFFFF"/>
            <text x="38" y="22" font-family="'Be Vietnam Pro', sans-serif" font-size="16.5" font-weight="700" fill="#102A43">Xiaomi</text>
        </svg>
        @break

    @case('oppo')
        <svg class="brand-logo-svg" viewBox="0 0 114 32" fill="none" aria-label="OPPO">
            <g stroke="#047857" stroke-width="2.9" fill="none">
                <ellipse cx="22" cy="15.5" rx="9.5" ry="6.4"/>
                <ellipse cx="45.5" cy="15.5" rx="8.6" ry="6.4"/>
                <line x1="36.9" y1="15.5" x2="36.9" y2="27" stroke-linecap="round"/>
                <ellipse cx="68.5" cy="15.5" rx="8.6" ry="6.4"/>
                <line x1="59.9" y1="15.5" x2="59.9" y2="27" stroke-linecap="round"/>
                <ellipse cx="91.5" cy="15.5" rx="9.5" ry="6.4"/>
            </g>
        </svg>
        @break

    @case('vivo')
        <svg class="brand-logo-svg" viewBox="0 0 104 32" fill="none" aria-label="vivo">
            <g fill="#415FFF">
                <path d="M16 10h3.9l4.6 10.6L29 10h3.8l-6.6 14.3c-.4.8-1.1 1.3-1.8 1.3-.8 0-1.5-.5-1.8-1.3L16 10z"/>
                <rect x="37.2" y="10" width="3.5" height="14.6" rx="1.75"/>
                <circle cx="38.95" cy="6.2" r="2"/>
                <path d="M45.5 10h3.9l4.6 10.6L58.5 10h3.8l-6.6 14.3c-.4.8-1.1 1.3-1.8 1.3-.8 0-1.5-.5-1.8-1.3L45.5 10z"/>
                <path fill-rule="evenodd" clip-rule="evenodd" d="M74 9.7c4.8 0 8.5 3.3 8.5 7.6S78.8 25 74 25s-8.5-3.3-8.5-7.7S69.2 9.7 74 9.7zm0 3.2c-2.8 0-4.9 1.9-4.9 4.4s2.1 4.5 4.9 4.5 4.9-1.9 4.9-4.5-2.1-4.4-4.9-4.4z"/>
            </g>
        </svg>
        @break

    @case('realme')
        <svg class="brand-logo-svg" viewBox="0 0 120 32" fill="none" aria-label="realme">
            <rect x="6" y="5" width="108" height="22" rx="6" fill="#FFC915"/>
            <text x="60" y="21.5" text-anchor="middle" font-family="'Be Vietnam Pro', sans-serif" font-size="15.5" font-weight="800" fill="#102A43" letter-spacing="0.02em">realme</text>
        </svg>
        @break

    @case('honor')
        <svg class="brand-logo-svg" viewBox="0 0 120 32" fill="none" aria-label="HONOR">
            <rect x="14" y="24" width="22" height="2.6" rx="1.3" fill="#0066FF"/>
            <text x="60" y="21" text-anchor="middle" font-family="'Be Vietnam Pro', sans-serif" font-size="17" font-weight="800" fill="#102A43" letter-spacing="0.16em">HONOR</text>
        </svg>
        @break

    @case('asus')
    @case('asus-rog')
        <svg class="brand-logo-svg" viewBox="0 0 132 32" fill="none" aria-label="ASUS ROG">
            <path d="M8 20.5c5-5.3 13.2-9.4 23.6-9.6-3.8 2.9-6.2 5.9-7.1 8.8 3.5-1.3 6.8-2.2 9.9-2.3-3.1 4.4-9.5 7-17.5 7-3.6 0-6.6-1.4-8.9-3.9zm12.8-3.5c-2.4 0-4.6.9-6.3 2.3 2 1.1 4.8 1.5 7.7 1 1.4-.3 2.9-1 4-1.9-1.7-.9-3.6-1.4-5.4-1.4z" fill="#D91E2A"/>
            <text x="41" y="21.5" font-family="'Be Vietnam Pro', sans-serif" font-size="14.5" font-weight="800" fill="#102A43" letter-spacing="0.06em">ASUS ROG</text>
        </svg>
        @break

    @default
        <span style="font-size:14px;font-weight:800;color:#102A43">{{ $tenHienThi }}</span>
@endswitch
