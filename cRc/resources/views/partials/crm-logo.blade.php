{{--
  The CRM Desk badge: the same badge as the cRc logo (partials/logo: rounded square, white letters, orange dot, the same
  dance) but reading "cRm" on the CRM pink (user's request). Used as the CRM Desk module logo in the sidebar.
  Optional: $class (extra classes).
--}}
<svg class="module-logo crm-badge logo-dance {{ $class ?? '' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" aria-hidden="true">
    <rect width="120" height="120" rx="28.5" fill="#D6336C"/>
    <g transform="translate(16.4 37) scale(0.5)">
        <g fill="none" stroke="#FFFFFF" stroke-width="16" stroke-linecap="round" stroke-linejoin="round">
            <path class="ld ld-1" d="M38.9 53.9 A22 22 0 1 0 38.9 82.1"/>
            <path class="ld ld-2" d="M72 0 V90 M72 0 H94 A22 22 0 0 1 94 44 H72 M86 44 L112 90"/>
            <path class="ld ld-3" d="M132 90 V57 A11 11 0 0 1 154 57 V90 M154 57 A11 11 0 0 1 176 57 V90"/>
        </g>
        <circle class="ld ld-4" cx="134" cy="-4" r="8" fill="#FFB84D"/>
    </g>
</svg>
