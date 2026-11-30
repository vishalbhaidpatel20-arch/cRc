{{--
  The logo of a product module: a coloured tile with an icon picked from words in its name. Module names are typed by
  an admin, so any name that matches nothing gets the general "cube" logo. First match wins: keep the specific rules
  (e-invoice, GST) above the general ones (invoice, reports). Needs: $name.
--}}
@php
    $logos = [
        // pattern => [from colour, to colour, svg paths]
        'e-?invoice' => ['#0ea5e9', '#2563eb', '<path d="M6 3h9l4 4v14H6z"/><path d="M15 3v4h4"/><path d="m9 14 2 2 4-4"/>'],
        'gst|tax' => ['#f97316', '#dc2626', '<path d="M19 5 5 19"/><circle cx="7.5" cy="7.5" r="2.5"/><circle cx="16.5" cy="16.5" r="2.5"/>'],
        'bill|invoic' => ['#6366f1', '#8b5cf6', '<path d="M6 2v20l3-2 3 2 3-2 3 2V2l-3 2-3-2-3 2z"/><path d="M9 9h6"/><path d="M9 13h6"/>'],
        'inventory|stock|warehouse' => ['#f59e0b', '#ea580c', '<path d="M3 21V9l9-5 9 5v12"/><path d="M7 21v-7h10v7"/><path d="M7 17.5h10"/>'],
        'payroll|salary' => ['#10b981', '#059669', '<rect x="2" y="6" width="20" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 12h.01"/><path d="M18 12h.01"/>'],
        '\bcrm\b|lead' => ['#ec4899', '#db2777', '<circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1"/>'],
        'purchas|procure' => ['#14b8a6', '#0891b2', '<circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/><path d="M2 3h3l2.7 12h11L21 7H6"/>'],
        'sale' => ['#22c55e', '#15803d', '<path d="m3 17 6-6 4 4 8-8"/><path d="M15 7h6v6"/>'],
        'account|ledger|financ' => ['#3b82f6', '#1e40af', '<path d="M4 4a2 2 0 0 1 2-2h14v18H6a2 2 0 0 0-2 2z"/><path d="M4 20V4"/><path d="M9 7h7"/><path d="M9 11h7"/>'],
        'report|dashboard|analytic' => ['#8b5cf6', '#6d28d9', '<path d="M3 3v18h18"/><path d="M8 17v-5"/><path d="M13 17V7"/><path d="M18 17v-8"/>'],
        'dispatch|deliver|logistic|transport' => ['#f97316', '#c2410c', '<path d="M2 6h12v10H2z"/><path d="M14 9h4l4 4v3h-8"/><circle cx="6" cy="18" r="2"/><circle cx="18" cy="18" r="2"/>'],
        'production|manufactur' => ['#64748b', '#334155', '<path d="M3 21V10l6 4v-4l6 4V4h4l2 17z"/><path d="M7 18h.01"/><path d="M12 18h.01"/><path d="M17 18h.01"/>'],
        'quality|inspect' => ['#84cc16', '#4d7c0f', '<path d="M12 2 4 5v6c0 5 3.4 9.3 8 11 4.6-1.7 8-6 8-11V5z"/><path d="m8.5 12 2.5 2.5 4.5-5"/>'],
        '\bhr\b|employee|human|attendance' => ['#f43f5e', '#be123c', '<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20a6.5 6.5 0 0 1 13 0"/><path d="M16 4.5a3.5 3.5 0 0 1 0 7"/><path d="M18 14.5a6.5 6.5 0 0 1 3.5 5.5"/>'],
        'expense|claim' => ['#eab308', '#a16207', '<path d="M20 7H5a2 2 0 0 1 0-4h13v4"/><path d="M3 5v14a2 2 0 0 0 2 2h15V7"/><path d="M16 14h.01"/>'],
        'asset' => ['#06b6d4', '#0e7490', '<rect x="4" y="3" width="16" height="18" rx="1"/><path d="M9 21v-4h6v4"/><path d="M8 7h.01"/><path d="M12 7h.01"/><path d="M16 7h.01"/><path d="M8 11h.01"/><path d="M12 11h.01"/><path d="M16 11h.01"/>'],
        'mobile|\bapp\b' => ['#a855f7', '#7e22ce', '<rect x="6" y="2" width="12" height="20" rx="3"/><path d="M11 18h2"/>'],
        'barcode|label|scan' => ['#475569', '#0f172a', '<path d="M4 6v12"/><path d="M8 6v12"/><path d="M11 6v12"/><path d="M15 6v12"/><path d="M17.5 6v12"/><path d="M20 6v12"/>'],
        'branch|office|multi' => ['#0d9488', '#115e59', '<circle cx="6" cy="5" r="2.5"/><circle cx="6" cy="19" r="2.5"/><circle cx="18" cy="8" r="2.5"/><path d="M6 7.5v9"/><path d="M18 10.5c0 4-6 3-11 6"/>'],
        '\bapi\b|integrat' => ['#2563eb', '#7c3aed', '<path d="m8 6-6 6 6 6"/><path d="m16 6 6 6-6 6"/><path d="m14 4-4 16"/>'],
    ];
    [$from, $to, $paths] = ['#5B4BDB', '#2f80ed', '<path d="m12 2 9 5v10l-9 5-9-5V7z"/><path d="m3 7 9 5 9-5"/><path d="M12 12v10"/>'];
    foreach ($logos as $pattern => $logo) {
        if (preg_match('/'.$pattern.'/i', $name)) {
            [$from, $to, $paths] = $logo;
            break;
        }
    }
@endphp
<span class="module-logo" style="background:linear-gradient(135deg,{{ $from }},{{ $to }});box-shadow:0 6px 14px {{ $from }}55">
    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">{!! $paths !!}</svg>
</span>
