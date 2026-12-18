@php $inCrm = request()->routeIs('crm.*'); $crmTheme = $inCrm || (request()->routeIs('search') && request()->query('module') === 'crm'); @endphp
<!DOCTYPE html>
<html lang="en" data-module="{{ $crmTheme ? 'crm' : 'support' }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'cRc') - cRc</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/crc-badge.svg') }}">
    <style>
        :root{--ink:#1F1A5C;--brand:#5B4BDB}
        *{box-sizing:border-box}
        body{margin:0;font-family:system-ui,-apple-system,"Segoe UI",sans-serif;background:#f4f6f8;color:#1f2933;min-height:100vh;display:flex;flex-direction:column}
        /* The navbar stays at the top while the page scrolls; anchors stop below it */
        html{scroll-padding-top:76px}
        header{position:sticky;top:0;z-index:50;flex-shrink:0;background:linear-gradient(90deg,#0b1f4d 0%,#12307a 55%,#1F1A5C 100%);color:#1F1A5C;padding:0 1.5rem 0 .75rem;height:56px;display:flex;justify-content:space-between;align-items:center}   /* no coloured line under the navbar (user's request, both desks) */
        header .who{font-size:.9rem;color:#fff}
        .user-btn{display:flex;align-items:center;gap:.45rem;background:transparent;border:0;color:#fff;font:inherit;font-size:.9rem;cursor:pointer;border-radius:999px;padding:.2rem .6rem .2rem .25rem;margin-left:.4rem;transition:background .15s}
        .user-btn:hover{background:#ffffff26}
        .u-ava{display:inline-flex;align-items:center;justify-content:center;flex:0 0 36px;width:36px;height:36px;border-radius:50%;overflow:hidden;background:#e4e8fb;color:#2b2f77;font-weight:700;font-size:.85rem;vertical-align:middle}
        .u-ava.big{flex-basis:52px;width:52px;height:52px;font-size:1.15rem}
        .u-ava img,.avatar.has-photo img{width:100%;height:100%;object-fit:cover;border-radius:50%}
        header .u-ava{flex-basis:32px;width:32px;height:32px;font-size:.85rem}
        .user-menu{position:fixed;inset:61px 12px auto auto;margin:0;width:min(320px,calc(100vw - 24px));max-height:calc(100dvh - 75px);overflow-y:auto;border:1px solid #e8eaf0;border-radius:10px;padding:1rem 1.1rem;background:#fff;color:#3e4a5b;box-shadow:0 16px 40px #0b1f4d2e}
        .um-head{display:flex;gap:.8rem;align-items:center;background:#f6f7f9;border-radius:6px;padding:.8rem .9rem}
        .um-head div{min-width:0;display:flex;flex-direction:column;align-items:flex-start;gap:.15rem;overflow-wrap:anywhere}
        .um-head b{color:#2b3445;font-size:1.02rem}
        .um-head .um-role{font-size:.9rem;color:#52606d}
        .um-head .badge{margin:0}
        .um-info{display:grid;grid-template-columns:auto minmax(0,1fr);gap:.1rem .8rem;margin:.6rem 0 0;padding:0 .6rem;font-size:.88rem}
        .um-info dt,.um-info dd{margin:0;padding:.35rem 0;border-bottom:1px solid #eef0f6}
        .um-info dt{color:#7b8794}
        .um-info dd{text-align:right;color:#2b3445;overflow-wrap:anywhere}
        .um-links{padding:.5rem 0;border-bottom:1px solid #e8eaf0}
        .um-links a,.um-out button{display:flex;align-items:center;gap:.65rem;padding:.55rem .6rem;border-radius:6px;color:#3e4a5b;text-decoration:none;font:inherit;font-size:.93rem}
        .um-links a:hover,.um-out button:hover{background:#eef0fb;color:#2b2f77}
        .um-links svg,.um-out svg{flex:0 0 auto;color:#6b7a90}
        .um-out{padding-top:.5rem;margin:0}
        .um-out button{width:100%;background:transparent;border:0;cursor:pointer;text-align:left}
        @media (max-width:899px){.user-name{display:none}}
        .logo{height:42px;width:42px;display:block;border:2px solid #fff;border-radius:12px}
        /* Dancing letters (partials/logo): a short dance every 6 seconds, non-stop while the pointer is on the logo */
        .logo-dance .ld{transform-box:fill-box;transform-origin:50% 100%;animation:crc-dance 6s ease-in-out infinite}
        .logo-dance .ld-2{animation-delay:.12s}
        .logo-dance .ld-3{animation-delay:.24s}
        .logo-dance .ld-4{animation-delay:.36s}
        a.brand:hover .logo-dance .ld,a.brand:focus-visible .logo-dance .ld,.login-logo-tile:hover .logo-dance .ld{animation:crc-hop .8s ease-in-out infinite}
        a.brand:hover .logo-dance .ld-2,.login-logo-tile:hover .logo-dance .ld-2{animation-delay:.1s}
        a.brand:hover .logo-dance .ld-3,.login-logo-tile:hover .logo-dance .ld-3{animation-delay:.2s}
        a.brand:hover .logo-dance .ld-4,.login-logo-tile:hover .logo-dance .ld-4{animation-delay:.3s}
        @keyframes crc-dance{0%,22%,100%{transform:none}4%{transform:translateY(-24px) rotate(-14deg)}8%{transform:translateY(0) scale(1.1,.88)}12%{transform:translateY(-16px) rotate(12deg)}17%{transform:translateY(0) scale(1.05,.95)}}
        @keyframes crc-hop{0%,100%{transform:none}30%{transform:translateY(-26px) rotate(-14deg)}55%{transform:translateY(0) scale(1.1,.88)}75%{transform:translateY(-12px) rotate(12deg)}}
        @media (prefers-reduced-motion:reduce){.logo-dance .ld,a.brand:hover .logo-dance .ld,.login-logo-tile:hover .logo-dance .ld{animation:none}}
        nav a.brand{display:flex;align-items:center;margin-right:1.5rem}
        nav a.brand:hover{text-decoration:none}
        nav{display:flex;align-items:center}
        /* Global search beside the logo (partials/global-search, js/search.js): searches only the module being used */
        .gsearch{position:relative;display:flex;align-items:center;width:min(340px,28vw);height:34px;margin-right:1rem;padding:0 .4rem 0 .3rem;border-radius:10px;background:#ffffff1a;border:1px solid #ffffff33;transition:background .15s,border-color .15s,box-shadow .15s}
        .gsearch:focus-within{background:#ffffff2e;border-color:#ffffff80;box-shadow:0 0 0 3px #ffffff26}
        .gs-mod{flex:none;padding:.12rem .5rem;border-radius:7px;font-size:.68rem;font-weight:700;letter-spacing:.02em;background:#ffffff26;color:#fff}
        /* the tag colour follows <html data-module> (a class on the form would go stale: partial.js copies only its inside) */
        html[data-module=crm] .gs-mod{background:#f06292}
        .gs-glass{flex:none;margin:0 .35rem 0 .55rem;color:#ffffffb3}
        .gsearch input[type=search]{flex:1;min-width:0;height:100%;padding:0;border:0;background:none;color:#fff;font:inherit;font-size:.85rem;outline:none}
        .gsearch input[type=search]::placeholder{color:#ffffffa6}
        .gs-drop{position:absolute;top:calc(100% + 8px);left:0;width:min(480px,calc(100vw - 1.5rem));max-height:min(70vh,520px);overflow-y:auto;overscroll-behavior:contain;padding:.4rem;background:#fff;border:1px solid #e3e9f5;border-radius:14px;box-shadow:0 20px 44px -14px #12307a59;z-index:70;color:#1f2933}
        .gs-drop[hidden]{display:none}
        .gs-results .gs-empty{margin:0;padding:.9rem .8rem;color:#7b8794;font-size:.88rem}
        .gs-group + .gs-group{margin-top:.3rem;padding-top:.3rem;border-top:1px solid #f0f2f6}
        .gs-head{display:flex;justify-content:space-between;align-items:center;padding:.35rem .6rem .2rem;font-size:.7rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9aa5b1}
        .gs-head a{text-transform:none;letter-spacing:0;font-size:.78rem}
        .gs-item{display:flex;align-items:center;gap:.65rem;padding:.45rem .6rem;border-radius:10px;color:inherit;text-decoration:none;outline:none}
        .gs-item:hover,.gs-item:focus{background:#f3f2ff;text-decoration:none}
        .gs-ic{flex:0 0 32px;height:32px;border-radius:9px;display:grid;place-items:center;background:#ece9ff;color:#5B4BDB}
        .gs-company{background:#e1efff;color:#1d6fc4}.gs-contact{background:#e1f5ea;color:#0b7a4b}.gs-user{background:#fde4ee;color:#c2255c}
        .gs-deal{background:#e1f5ea;color:#0b7a4b}.gs-task{background:#fff1d6;color:#b26b00}.gs-campaign{background:#fde4ee;color:#b0267a}
        .gs-tx{min-width:0;display:flex;flex-direction:column}
        .gs-tx b{font-size:.88rem;font-weight:600;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .gs-tx small{font-size:.76rem;color:#7b8794;overflow:hidden;text-overflow:ellipsis;white-space:nowrap}
        .gs-tx mark{background:#fff1b8;color:inherit;border-radius:3px;padding:0 1px;font-weight:700}
        .gs-all{display:block;margin-top:.3rem;padding:.55rem .6rem;border-top:1px solid #f0f2f6;font-size:.84rem;font-weight:600;text-align:center}
        .search-page .gs-results{margin-top:.4rem}
        .search-page .gs-item{padding:.6rem .7rem}
        @media (max-width:860px){.gsearch{width:auto;flex:1;margin-right:.5rem}.gs-mod{display:none}}
        @media (max-width:640px){.gsearch{height:38px}.gs-drop{position:fixed;top:70px;left:.5rem;right:.5rem;width:auto}}
        .badge{background:#2f80ed;color:#fff;border-radius:999px;padding:.1rem .6rem;margin-left:.4rem;font-size:.75rem;text-transform:uppercase}
        header .who button{background:transparent;color:#fff;border:1px solid #6aa7ff;border-radius:6px;padding:.3rem .8rem;cursor:pointer}
        main{width:100%;max-width:960px;margin:2rem auto;padding:0 1rem;flex:1 0 auto}
        /* No forced minimum height: a page with little content does not scroll, and the footer rests at the bottom of the
           screen (body is a column at least 100vh tall and .app-body takes the spare room). Longer pages scroll as usual. */
        footer.site{flex:0 0 auto;background:linear-gradient(90deg,#0b1f4d 0%,#12307a 55%,#1F1A5C 100%);color:#fff;padding:.45rem 1.5rem;font-size:.8rem}
        /* One-table list pages have no footer (the marker is inside the page content, so it follows in-place navigation). Other pages:
           js/footer.js hides it when the content fits the screen. */
        body:has(main [data-no-footer]) footer.site{display:none}
        footer.site .f-row{display:flex;align-items:center;justify-content:center;gap:.4rem 1rem}
        footer.site .f-brand{display:flex;align-items:center;justify-content:center;gap:.8rem}
        footer.site .f-brand .f-logo{width:42px;height:42px;flex:none;display:block;border:2px solid #fff;border-radius:12px}
        /* CRM Desk pages wear the CRM pink (user's request): navbar, cRc logo and footer. <html data-module> is set by the
           server and, after in-place navigation, from the #module-theme marker by public/js/sidebar.js. */
        html[data-module=crm] header,html[data-module=crm] footer.site{background:linear-gradient(90deg,#4a1240 0%,#8e1f63 55%,#b0267a 100%)}
        html[data-module=crm] svg.logo-dance > rect{fill:#D6336C}
        .side-menu svg.crm-badge{display:block;flex:none;padding:0;background:none}
        /* Support Desk logo animation (partials/sidebar .sup-logo): every 6 s the headset tilts as if listening, sound waves
           ring out and the orange mic dot blinks; on hover it bobs, a glowing ring pulses and the items slide in one by one. */
        .sup-logo{position:relative;overflow:visible}
        .sup-logo .sup-head{transform-box:fill-box;transform-origin:50% 60%;animation:sup-listen 6s ease-in-out infinite}
        .sup-logo .sup-dot{transform-box:fill-box;transform-origin:center;animation:sup-blink 6s ease-in-out infinite}
        .sup-wave{position:absolute;inset:0;border-radius:inherit;border:2px solid #7c6ff0;opacity:0;pointer-events:none;animation:sup-wave 6s ease-out infinite}
        .sup-wave-2{animation-delay:.35s}
        @keyframes sup-listen{0%,78%,100%{transform:none}82%{transform:rotate(-10deg)}86%{transform:rotate(8deg)}90%{transform:rotate(-5deg)}94%{transform:rotate(2deg)}}
        @keyframes sup-blink{0%,78%,100%{transform:scale(1);opacity:1}84%{transform:scale(1.8);opacity:.6}90%{transform:scale(1);opacity:1}}
        @keyframes sup-wave{0%,78%{opacity:0;transform:scale(1)}80%{opacity:.7;transform:scale(1)}100%{opacity:0;transform:scale(1.55)}}
        .side-item[data-item=support]:hover .sup-head{animation:sup-bob .9s ease-in-out infinite}
        .side-item[data-item=support]:hover .sup-dot{animation:sup-blink-fast .9s ease-in-out infinite}
        .side-item[data-item=support]:hover .sup-logo{animation:sup-glow 1.6s ease-in-out infinite}
        .side-item[data-item=support]:hover .sup-wave{animation:sup-wave-hover 1.6s ease-out infinite}
        .side-item[data-item=support]:hover .sup-wave-2{animation-delay:.5s}
        @keyframes sup-bob{0%,100%{transform:translateY(0) rotate(0)}30%{transform:translateY(-2px) rotate(-6deg)}70%{transform:translateY(1px) rotate(5deg)}}
        @keyframes sup-blink-fast{0%,100%{opacity:1}50%{opacity:.35}}
        @keyframes sup-glow{0%,100%{box-shadow:0 4px 10px #12307a26,0 0 0 0 #5b4bdb55}50%{box-shadow:0 6px 16px #5b4bdb55,0 0 0 5px #5b4bdb1f}}
        @keyframes sup-wave-hover{0%{opacity:.6;transform:scale(1)}100%{opacity:0;transform:scale(1.5)}}
        /* its items slide in one after another on hover (not on every page change, the sidebar is redrawn then) */
        .side-item[data-item=support]:not(.open):hover > .side-fly > *{animation:sup-item .32s cubic-bezier(.2,.7,.2,1) both}
        @keyframes sup-item{from{opacity:0;transform:translateX(-8px)}to{opacity:1;transform:none}}
        .side-item[data-item=support] > .side-fly > :nth-child(2){animation-delay:.03s}
        .side-item[data-item=support] > .side-fly > :nth-child(3){animation-delay:.06s}
        .side-item[data-item=support] > .side-fly > :nth-child(4){animation-delay:.09s}
        .side-item[data-item=support] > .side-fly > :nth-child(5){animation-delay:.12s}
        .side-item[data-item=support] > .side-fly > :nth-child(6){animation-delay:.15s}
        .side-item[data-item=support] > .side-fly > :nth-child(7){animation-delay:.18s}
        .side-item[data-item=support] > .side-fly > :nth-child(n+8){animation-delay:.21s}
        @media (prefers-reduced-motion:reduce){.sup-logo,.sup-logo *,.side-item[data-item=support] > .side-fly > *{animation:none !important}.sup-wave{display:none}}
        /* The cRm badge dances like the header logo while its module is hovered */
        .side-item:hover svg.crm-badge .ld{animation:crc-hop .8s ease-in-out infinite}
        .side-item:hover svg.crm-badge .ld-2{animation-delay:.1s}
        .side-item:hover svg.crm-badge .ld-3{animation-delay:.2s}
        .side-item:hover svg.crm-badge .ld-4{animation-delay:.3s}
        @media (prefers-reduced-motion:reduce){.side-item:hover svg.crm-badge .ld{animation:none}}
        html[data-module=crm] footer.site .f-tag{color:#ffc2dc}
        html[data-module=crm] footer.site .f-copy{color:#f7c6dc}
        html[data-module=crm] header .bell-btn{border-color:#ff9cc6}
        header,footer.site{transition:background .3s}
        footer.site .f-name{color:#fff;font-weight:700;font-size:.9rem}
        footer.site .f-tag{color:#9dc2ff;font-size:.75rem;margin-top:0}
        footer.site .f-text{display:flex;flex-direction:column;align-items:flex-start;text-align:left;gap:.1rem}
        footer.site .f-copy{font-size:.75rem;color:#b7cdf5}
        /* Pages with a data grid, and the dashboards, use the full width of the window */
        main:has(.grid-skeleton:not([data-page-size])),main:has(table[data-grid]:not([data-page-size])),main:has(.grid-host:not([data-page-size])),main:has(.dash-hero),main:has(.contact-grid){max-width:none;padding:0 1.5rem}
        .grid-host{width:100%;margin-top:1rem;--ag-font-size:14px;border-radius:12px;box-shadow:0 1px 3px #12307a14,0 6px 18px #12307a0f}
        .grid-host .row-new{background:#eafaf1}
        /* Grid cells: blue links (ticket numbers, names), buttons that fit the row */
        .grid-host .ag-cell a:not(.btn):not(.pill){color:#1d5fd1;font-weight:600;text-decoration:none}
        .grid-host .ag-cell a:not(.btn):not(.pill):hover{color:#12307a;text-decoration:underline}
        .grid-host .ag-cell a.pill{text-decoration:none}
        .grid-host .ag-cell .pill,.grid-host .ag-cell .tag,.grid-host .ag-cell .nw{white-space:nowrap}
        .grid-host .ag-cell .btn{padding:.35rem .8rem;font-size:.82rem;border-radius:8px}
        .grid-host .ag-header-cell-text{letter-spacing:.01em}
        .grid-host .ag-paging-panel{color:#52606d;font-size:.85rem}
        .grid-host .ag-paging-button:not(.ag-disabled){color:#12307a}
        /* Plain-table fallback (no JavaScript) and the "No ... found" message: same look as the grid */
        table.list{background:#fff;border:1px solid #e3e9f5;border-radius:12px;border-collapse:separate;border-spacing:0;overflow:hidden}
        table.list th{background:#f2f6fd;color:#12307a;font-weight:600;border-bottom:1px solid #e3e9f5;padding:.7rem .8rem}
        table.list td{border-bottom:1px solid #edf1f8;padding:.65rem .8rem}
        table.list tr:last-child td{border-bottom:0}
        table.list td[colspan].muted{text-align:center;padding:1.6rem .8rem;font-style:italic}
        /* Page headings, a little smaller everywhere (user's request 2026-12-18). The dashboard hero keeps its own size. */
        h1{font-size:1.5rem}
        h2{font-size:1.2rem}
        h3{font-size:1rem}
        .card{background:#fff;border-radius:10px;padding:1.5rem;box-shadow:0 1px 3px #0001}
        .error{color:#b42318;font-size:.85rem;margin-top:.3rem}
        nav a{color:#fff;margin-left:1.2rem;text-decoration:none;font-weight:500;padding:.35rem .7rem;border-radius:8px;transition:background .15s,color .15s,box-shadow .15s}
        nav a:hover{color:#fff;background:#ffffff26;text-decoration:none}
        header .who button{transition:background .15s,color .15s,border-color .15s}
        header .who button:hover{background:#ffffff26;color:#fff;border-color:#fff}
        nav a.brand,nav a.brand:hover{margin-left:0;padding:0;background:none;box-shadow:none}
        table.list{width:100%;border-collapse:collapse;margin-top:1rem}
        table.list th{text-align:left;border-bottom:1px solid #cbd2d9;padding:.4rem}
        table.list td{border-bottom:1px solid #eee;padding:.4rem}
        .muted{color:#7b8794}
        .flash{color:#067647;margin:.6rem 0}
        .filters{display:flex;gap:.5rem;flex-wrap:wrap;margin-top:1rem}
        .filters input,.filters select,.f input,.f select{padding:.5rem;border:1px solid #cbd2d9;border-radius:6px}
        .f input,.f select{width:100%;margin:.3rem 0 .6rem}
        .f textarea{display:block;width:100%;margin:.3rem 0 .6rem;padding:.5rem;border:1px solid #cbd2d9;border-radius:6px;font:inherit;resize:vertical}
        .filters input[name=q]{width:250px}
        .btn{display:inline-block;padding:.5rem 1rem;background:#1F1A5C;color:#fff;border:0;border-radius:6px;cursor:pointer;text-decoration:none;font-size:.9rem}
        .btn.light{background:#e4e7eb;color:#1f2933}
        .tag{font-size:.75rem;background:#e4e7eb;border-radius:999px;padding:.1rem .5rem}
        .tag.on{background:#cdeede;color:#0b5b3a}
        .tag.off{background:#fde8e8;color:#b42318}
        .tag.critical{background:#fde8e8;color:#b42318}
        .tag.high{background:#fff0d6;color:#9a5b00}
        .tag.medium{background:#e7f0ff;color:#1d4e9e}
        .tag.low{background:#e4e7eb;color:#52606d}
        .overdue{color:#b42318;font-weight:600}

        /* Contact page / conversation log */
        .contact-grid{display:grid;grid-template-columns:360px minmax(0,1fr);gap:1.5rem;align-items:start}
        .contact-grid > *{min-width:0}
        @media (max-width:920px){.contact-grid{grid-template-columns:minmax(0,1fr)}}
        .contact-grid aside{background:#fff;border:1px solid #e8eaf0;border-radius:16px;overflow:hidden;box-shadow:0 2px 8px #1f1a5c14}
        .prof-hero{text-align:center;padding:0 1rem .8rem;border-bottom:1px solid #eef0f6}
        .prof-banner{height:52px;margin:0 -1rem;background:linear-gradient(120deg,#0b1f4d,#5B4BDB 60%,#2f80ed)}
        .avatar.xl{width:64px;height:64px;flex-basis:64px;margin:-32px auto .35rem;font-size:1.3rem;border:3px solid #fff;position:relative}
        .prof-name{font-size:1.1rem;line-height:1.3;font-weight:700;color:#1f2933}
        .prof-quick{display:flex;justify-content:center;gap:.4rem;margin-top:.55rem;flex-wrap:wrap}
        .prof-quick a{font-size:.82rem;font-weight:600;color:#4a3fb0;background:#ece9ff;border-radius:999px;padding:.2rem .8rem;text-decoration:none}
        .prof-quick a:hover{background:#5B4BDB;color:#fff}
        .prof-body{padding:.2rem 1rem 1rem}
        .prof-label{font-size:.78rem;text-transform:uppercase;letter-spacing:.04em;color:#7b8794;margin:0 0 .4rem}
        .avatar{flex:0 0 56px;width:56px;height:56px;border-radius:50%;background:linear-gradient(135deg,#5B4BDB,#2f80ed);color:#fff;display:flex;align-items:center;justify-content:center;font-weight:600;font-size:1.05rem;box-shadow:0 4px 10px #5b4bdb40}
        .kv{display:grid;grid-template-columns:96px minmax(0,1fr);font-size:.88rem;margin:.2rem 0 .7rem}
        .kv dt,.kv dd{padding:.38rem 0;border-bottom:1px solid #eef0f6}
        .kv dt{color:#7b8794;font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;display:flex;align-items:center;white-space:nowrap}
        .kv dd{margin:0;overflow-wrap:anywhere;font-weight:500;color:#1f2933}
        .kv dt:nth-last-of-type(1),.kv dd:nth-last-of-type(1){border-bottom:0}
        hr.soft{border:0;border-top:1px solid #e5e5ea;margin:1rem 0}
        .pill{display:inline-block;font-size:.78rem;line-height:1.5;padding:.1rem .65rem;border-radius:999px;background:#e4e7eb;color:#52606d}
        .pill.green{background:#cdeede;color:#0b5b3a}
        .pill.teal{background:#c8ece4;color:#0b5b50;font-size:.85rem;padding:.15rem .75rem}
        .pill.bug,.pill.late{background:#fbd6d6;color:#a11a1a}
        .pill.customization{background:#e1dcff;color:#4a3fb0}
        .pill.query{background:#dbe8ff;color:#1d4e9e}
        .pill.follow_up,.pill.fu{background:#fbe3b0;color:#7a5200}
        .pill.done{background:#e4e7eb;color:#52606d}
        /* Ticket status pills (st-<status>) */
        .pill.st-open{background:#dbe8ff;color:#1d4e9e}
        .pill.st-in_progress{background:#e1dcff;color:#4a3fb0}
        .pill.st-waiting{background:#fbe3b0;color:#7a5200}
        .pill.st-resolved{background:#cdeede;color:#0b5b3a}
        .btn.outline{background:#fff;color:#1f2933;border:1px solid #cbd2d9}
        .btn.block{display:block;width:100%;text-align:center}
        .log-panel{border:1px solid #e8eaf0;border-radius:14px;padding:1.1rem 1.3rem 1.2rem;background:#fff;box-shadow:0 1px 2px #1f1a5c0f}
        .log-panel h3{margin:0 0 .8rem;font-size:1.05rem;color:#1f2933}
        .log-panel select,.log-panel input,.log-panel textarea{width:100%;padding:.5rem .7rem;border:1px solid #d5d8dd;border-radius:8px;background:#fff;font:inherit;font-size:.92rem}
        .log-panel select:focus,.log-panel input:focus,.log-panel textarea:focus{outline:2px solid #5b4bdb33;border-color:#5B4BDB}
        .log-panel textarea{resize:vertical;min-height:96px}
        .log-panel label{font-size:.8rem;color:#7b8794;display:block;margin:.6rem 0 .25rem}
        .log-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(240px,100%),1fr));gap:.2rem 1rem;margin-top:.2rem}
        .log-two label{margin-top:.5rem}
        .row3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem}
        @media (max-width:560px){.row3{grid-template-columns:1fr}}
        .log-foot{display:flex;justify-content:flex-end;align-items:center;gap:.8rem;margin-top:.7rem;flex-wrap:wrap}
        .hist-head{display:flex;justify-content:space-between;align-items:center;margin-top:1.6rem}
        .hist-head h3{margin:0;font-size:1.05rem;color:#1f2933}
        .hist-head .muted{background:#f1f3f9;border-radius:999px;padding:.1rem .75rem;font-size:.8rem}
        .hist-item{display:flex;gap:.9rem;padding:.9rem 1.05rem;margin-top:.7rem;background:#fff;border:1px solid #e8eaf0;border-left:3px solid #5B4BDB;border-radius:12px;box-shadow:0 1px 2px #1f1a5c0f;line-height:1.5;transition:box-shadow .12s}
        .hist-item:hover{box-shadow:0 6px 16px #1f1a5c1a}
        .hist-icon{flex:0 0 38px;width:38px;height:38px;border-radius:12px;background:#ece9ff;display:flex;align-items:center;justify-content:center;color:#4a3fb0}
        .hist-top{display:flex;justify-content:space-between;gap:1rem;margin-bottom:.15rem}
        .hist-top strong{color:#1f2933;text-transform:capitalize}
        /* Conversations as cards side by side (admin dashboard); the last row stretches, so no empty slot is left */
        .hist-grid{display:flex;flex-wrap:wrap;gap:.7rem;margin-top:.7rem}
        .hist-grid .hist-item{flex:1 1 360px;min-width:0;margin:0}
        .hist-grid > p{margin:0}
        /* Compressed grid (more rows chosen, or a short screen): smaller type and tighter lines, so a cell still has its TWO
           lines. Nothing is hidden or forced onto one line: names, tags and second lines must stay readable. */
        main:has([data-no-footer]){margin-bottom:.5rem}
        /* One-table list pages: less blank space around the title, filters and grid. */
        main:has([data-no-footer]) > .card{padding:.85rem 1rem}
        main:has([data-no-footer]) > .card .filters{margin-top:.55rem}
        main:has([data-no-footer]) > .card .grid-host,main:has([data-no-footer]) > .card .grid-skeleton{margin-top:.55rem}
        .one-line{display:block;min-width:0;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
        .grid-compact{--ag-font-size:12.5px}
        .grid-compact .ag-cell span[title]{line-height:1.2!important}
        .grid-compact .ag-cell .tag,.grid-compact .ag-cell .pill{font-size:.68rem;line-height:1.2;padding-top:0;padding-bottom:0}
        .grid-compact .ag-cell small,.grid-compact .ag-cell div.muted,.grid-compact .ag-cell .pg-reason,.grid-compact .ag-cell .pg-cap{font-size:.72rem!important;line-height:1.2;margin-top:0}
        .grid-compact .ag-cell .cl-ava{width:26px;height:26px;flex-basis:26px;font-size:.72rem;border-radius:7px}
        .grid-compact .ag-cell .cl-name{gap:.5rem}
        .grid-host.grid-compact .ag-cell .btn,.grid-compact .ag-cell select,.grid-compact .ag-cell input:not([type=checkbox]){min-height:0!important;padding-top:.1rem!important;padding-bottom:.1rem!important}
        .grid-compact .ag-cell .pin-btn{width:26px;height:26px}
        /* Pins (partials/pin-button, js/pins.js): pinned rows stay at the top, tinted. Without JavaScript there is no button. */
        html:not(.js) .pin-btn{display:none}
        /* No column of its own: the pin sits at the right edge of the name cell. It shows on row hover, and stays on a pinned row. */
        .grid-host .ag-cell:has(.pin-btn){padding-right:40px}
        .grid-host .ag-cell .pin-btn{position:absolute;right:4px;top:50%;transform:translateY(-50%);opacity:0;transition:opacity .12s}
        .grid-host .ag-row-hover .pin-btn,.grid-host .ag-cell .pin-btn.on,.grid-host .ag-cell .pin-btn:focus-visible{opacity:1}
        @media (hover:none){.grid-host .ag-cell .pin-btn{opacity:.55}}   /* touch: there is no hover to reveal it */
        .pin-btn{display:flex;align-items:center;justify-content:center;width:32px;height:32px;padding:0;border:0;border-radius:8px;background:none;color:#9aa5b8;cursor:pointer}
        .pin-btn:hover{background:#ece9ff;color:#5B4BDB}
        .pin-btn.on{color:#5B4BDB;background:#ece9ff}
        .grid-host .row-pinned{background:#f7f5ff}
        .pin-toast{position:fixed;left:50%;bottom:1.25rem;transform:translateX(-50%);max-width:calc(100vw - 2rem);background:#1F1A5C;color:#fff;padding:.6rem 1.1rem;border-radius:999px;box-shadow:0 10px 30px #0004;font-size:.9rem;z-index:80;text-align:center}
        .pin-toast[hidden]{display:none}
        /* Where am I (partials/breadcrumbs): sits in the space above the content, so pages do not get taller */
        .crumbs{margin:-1.5rem 0 .4rem;min-height:1.1rem;font-size:.82rem;line-height:1.35}
        .crumbs:empty{display:none}
        .crumbs ol{display:flex;flex-wrap:wrap;align-items:center;margin:0;padding:0;list-style:none;color:#7b8794}
        .crumbs li + li::before{content:"\203A";margin:0 .45rem;color:#aab2bd}
        .crumbs a{margin:0;padding:0;border-radius:0;font-weight:500;color:#1d5fd1;text-decoration:none}   /* undo the header menu's "nav a" style */
        .crumbs a:hover{color:#12307a;background:none;text-decoration:underline}
        .crumbs [aria-current]{color:#1F1A5C;font-weight:700;overflow-wrap:anywhere}
        @media (max-width:860px){.crumbs{margin:-.6rem 0 .4rem}}
        /* The section being viewed: no box behind it, just a short rounded line under the word (a bar on the left in the menu) */
        header nav a.active,header nav a.active:hover{position:relative;background:none;box-shadow:none}
        header nav a.active::after{content:"";position:absolute;left:50%;bottom:-.2rem;width:22px;height:3px;margin-left:-11px;border-radius:3px;background:linear-gradient(90deg,#00b4d8,#8fd8ff);box-shadow:0 0 8px #00b4d8aa}
        @media (max-width:1100px){header nav a.active::after{left:0;top:50%;bottom:auto;width:3px;height:18px;margin:-9px 0 0;background:#00b4d8}}
        /* Pop-up dialogs */
        dialog.modal{border:0;border-radius:14px;padding:1.3rem 1.4rem;width:min(520px,92vw);max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px #0004;color:inherit}
        dialog.modal.wide{width:min(640px,94vw)}
        dialog.modal::backdrop{background:#1f1a5c66}
        /* Pop-up forms (the modal component, class .fm): gradient header with an icon, soft fields, sticky footer. Same look for every create/edit form. */
        dialog.modal.fm{padding:0;width:min(560px,94vw);max-height:90vh;max-height:90dvh;overflow:hidden;border-radius:20px;box-shadow:0 30px 80px -10px #0b1f4d80,0 0 0 1px #ffffff22}
        dialog.modal.fm.wide{width:min(680px,94vw)}
        dialog.modal.fm::backdrop{background:#0b1f4d8c;backdrop-filter:blur(3px)}
        dialog.modal.fm[open]{display:block;animation:fm-in .28s cubic-bezier(.2,.8,.2,1)}
        @keyframes fm-in{from{opacity:0;transform:translateY(16px) scale(.97)}to{opacity:1;transform:none}}
        dialog.modal.fm > form.f{display:flex;flex-direction:column;max-height:90vh;max-height:90dvh;margin:0}
        .fm .fm-head{position:relative;overflow:hidden;flex:none;display:flex;align-items:center;gap:.9rem;padding:1.15rem 1.4rem;color:#fff;background:linear-gradient(120deg,#0b1f4d 0%,#12307a 55%,#5B4BDB 100%)}
        .fm .fm-head::before{content:"";position:absolute;right:-30px;top:-50px;width:150px;height:150px;border-radius:50%;background:#ffffff14}
        .fm .fm-head::after{content:"";position:absolute;right:60px;bottom:-60px;width:100px;height:100px;border-radius:50%;background:#ffffff0d}
        html[data-module=crm] .fm .fm-head{background:linear-gradient(120deg,#4a1240 0%,#8e1f63 55%,#D6336C 100%)}
        .fm .fm-ic{position:relative;z-index:1;flex:none;display:grid;place-items:center;width:46px;height:46px;border-radius:14px;background:#ffffff26;border:1px solid #ffffff47;box-shadow:inset 0 1px 0 #ffffff33}
        .fm .fm-ttl{position:relative;z-index:1;flex:1;min-width:0}
        .fm .fm-ttl h3{margin:0;font-size:1.2rem;font-weight:700;color:#fff;line-height:1.25}
        .fm .fm-ttl p{margin:.15rem 0 0;font-size:.8rem;color:#cfdcff}
        .fm .fm-head .modal-x{position:relative;z-index:1;flex:none;display:grid;place-items:center;width:34px;height:34px;padding:0;border-radius:50%;background:#ffffff26;color:#fff;font-size:1.3rem;transition:background .15s,transform .15s}
        .fm .fm-head .modal-x:hover{background:#ffffff4d;transform:rotate(90deg)}
        .fm .fm-body{flex:1 1 auto;min-height:0;overflow-y:auto;overscroll-behavior:contain;padding:1.2rem 1.4rem .3rem;scrollbar-width:thin}
        .fm .fm-body label{display:block;margin:.1rem 0 0;font-size:.8rem;font-weight:600;letter-spacing:.01em;color:#34457a}
        .fm .fm-body input:not([type=checkbox]):not([type=radio]):not([type=file]):not([type=hidden]),.fm .fm-body select,.fm .fm-body textarea{display:block;width:100%;box-sizing:border-box;margin:.3rem 0 .9rem;padding:.62rem .8rem;font:inherit;font-size:.93rem;color:#1f2933;background:#f6f8fe;border:1.5px solid #dbe3f3!important;border-radius:11px!important;transition:border-color .15s,box-shadow .15s,background .15s}
        .fm .fm-body textarea{min-height:96px;resize:vertical;line-height:1.5}
        .fm .fm-body input:hover,.fm .fm-body select:hover,.fm .fm-body textarea:hover{border-color:#b9c7e6!important}
        .fm .fm-body input:focus,.fm .fm-body select:focus,.fm .fm-body textarea:focus{outline:none;background:#fff;border-color:#5B4BDB!important;box-shadow:0 0 0 4px #5b4bdb24}
        html[data-module=crm] .fm .fm-body :is(input,select,textarea):focus{border-color:#D6336C!important;box-shadow:0 0 0 4px #d6336c22}
        .fm .fm-body input::placeholder,.fm .fm-body textarea::placeholder{color:#9aa8c4}
        .fm .fm-body .error{margin:-.55rem 0 .9rem;padding:.3rem .6rem;border-radius:8px;background:#fdecec;color:#b42318;font-size:.78rem}
        .fm .fm-body p.muted{margin:0 0 .9rem;padding:.5rem .75rem;border-radius:10px;background:#f1f5ff;color:#52628a;font-size:.84rem}
        .fm .modal-foot{flex:none;margin:0;padding:.85rem 1.4rem;gap:.6rem;background:#f6f8fe;border-top:1px solid #e3e9f5}
        .fm .modal-foot .btn{padding:.55rem 1.3rem;border-radius:11px;font-weight:600;font-size:.9rem;transition:transform .12s,box-shadow .15s,background .15s}
        .fm .modal-foot .btn:not(.outline){background:linear-gradient(135deg,#5B4BDB,#1F1A5C);box-shadow:0 6px 14px -4px #5b4bdb88}
        .fm .modal-foot .btn:not(.outline):hover{transform:translateY(-1px);box-shadow:0 10px 18px -6px #5b4bdbaa}
        .fm .modal-foot .btn.outline{border:1.5px solid #cdd7ee;color:#34457a}
        .fm .modal-foot .btn.outline:hover{background:#eef2fc}
        html[data-module=crm] .fm .modal-foot .btn:not(.outline){background:linear-gradient(135deg,#f06292,#D6336C);box-shadow:0 6px 14px -4px #d6336c88}
        @media (prefers-reduced-motion:reduce){dialog.modal.fm[open]{animation:none}.fm .fm-head .modal-x:hover{transform:none}}
        /* My profile: the /account page and the header pop-up */
        .me{max-width:34rem;margin:0 auto}
        .me .card{padding:0;overflow:hidden}
        .me .kv{grid-template-columns:110px minmax(0,1fr)}
        .me .kv dd{overflow-wrap:anywhere}
        .me .danger{margin-top:1rem;padding:1rem}
        .me .waiting{background:#fff7e6;border:1px solid #f5d489;border-radius:10px;padding:.7rem .85rem;margin-bottom:.7rem;font-size:.88rem;overflow-wrap:anywhere}
        .me .waiting form{margin-top:.5rem}
        #me-modal .card{box-shadow:none;border:1px solid #e8eaf0;border-radius:12px;margin:0}
        #me-modal .me-x{position:absolute;top:.5rem;right:.7rem;z-index:2}
        #me-modal [data-me-view]{padding-top:1.6rem}
        .me .prof-body form.f{margin-top:.8rem}
        .me-note{background:#e3f7ec;color:#0b5b3a;border-radius:8px;padding:.55rem .75rem;margin-bottom:.7rem;font-size:.9rem}
        .me-more{display:inline-block;margin-top:.7rem;font-size:.85rem;color:#b42318}
        .modal-head{display:flex;justify-content:space-between;align-items:center}
        .modal-x{background:none;border:0;font-size:1.6rem;line-height:1;cursor:pointer;color:#7b8794;padding:0 .3rem}
        .modal-foot{display:flex;justify-content:flex-end;gap:.6rem;margin-top:.6rem}
        tr.row-new td{background:#f0fbf4}
        .stat-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.8rem}
        .stat{display:flex;flex-direction:column;gap:.15rem;background:#fff;border:1px solid #e5e5ea;border-radius:12px;padding:.9rem 1rem;text-decoration:none;color:inherit}
        a.stat:hover{border-color:#5B4BDB}
        .stat-n{font-size:1.7rem;font-weight:600;line-height:1.1}
        .stat.warn .stat-n{color:#9a5b00}
        .stat.bad .stat-n{color:#b42318}
        .bar{display:flex;height:14px;border-radius:7px;overflow:hidden;background:#eef0f3;min-width:14px}
        .bar span{display:block;min-width:4px}
        .hist-tags{display:flex;gap:.4rem;flex-wrap:wrap;align-items:center;margin-top:.4rem}
        /* Data grid placeholder (js/grid-size.js marks <html class="js"> before the first paint): the plain table is never shown
           while the grid loads, so the unpaginated rows cannot flash. Without JavaScript the table shows instead. */
        html.js .grid-skeleton ~ table[data-grid]{display:none}
        html:not(.js) .grid-skeleton{display:none}
        .grid-skeleton{width:100%;margin-top:1rem;border:1px solid #e3e9f5;border-radius:12px;background:#fff;overflow:hidden}
        .grid-skeleton .gs-head{height:49px;background:#f2f6fd;border-bottom:1px solid #e3e9f5}
        .grid-skeleton .gs-row{height:56px;border-bottom:1px solid #edf1f8;display:flex;align-items:center;padding:0 16px}
        .grid-skeleton .gs-row span{display:block;width:60%;height:10px;border-radius:5px;background:linear-gradient(90deg,#eef2f8 25%,#e2e9f5 50%,#eef2f8 75%);background-size:200% 100%;animation:gs-shine 1.2s linear infinite}
        @keyframes gs-shine{to{background-position:-200% 0}}
        /* Notification bell (partials/notification-bell.blade.php, js/notifications.js) */
        .hright{display:flex;align-items:center;gap:1rem}
        .bell{position:relative}
        header .bell-btn{position:relative;display:flex;align-items:center;justify-content:center;width:34px;height:34px;border:1px solid #6aa7ff;border-radius:50%;background:transparent;color:#fff;padding:0;margin:0;text-decoration:none;transition:background .15s,color .15s,border-color .15s,box-shadow .15s}
        header .bell-btn:hover{background:#ffffff26;color:#fff;border-color:#fff;text-decoration:none}
        .hright{gap:.6rem}
        .hright .who{margin-left:.5rem}
        header .cal-btn.active{background:#ffffff33;border-color:#fff;color:#fff}
        .bell-count{position:absolute;top:-5px;right:-5px;min-width:18px;height:18px;padding:0 4px;border-radius:9px;background:#d92d20;color:#fff;font-size:.7rem;font-weight:600;line-height:18px;text-align:center}
        .bell-count[hidden]{display:none}
        .bell-panel{position:absolute;right:0;top:calc(100% + 10px);width:380px;max-width:92vw;background:#fff;border:1px solid #e5e5ea;border-radius:12px;box-shadow:0 12px 40px #0003;z-index:60;overflow:hidden}
        .bell-panel[hidden]{display:none}
        .bell-head{display:flex;justify-content:space-between;align-items:center;padding:.7rem 1rem;border-bottom:1px solid #eee}
        header .bell-link{border:0;background:none;padding:0;color:#5B4BDB;font-size:.85rem;cursor:pointer}
        header .bell-link:hover{text-decoration:underline}
        .bell-list{max-height:60vh;overflow-y:auto}
        .bell-item{display:grid;grid-template-columns:auto 1fr;gap:.2rem .6rem;padding:.7rem 1rem;border-bottom:1px solid #f0f0f3;color:#1f2933;text-decoration:none!important;margin:0!important;font-weight:400!important}
        .bell-item:hover{background:#f8f7ff}
        .bell-item.unread{background:#f3f0ff;box-shadow:inset 3px 0 0 #5B4BDB}
        .bell-text{font-size:.9rem;overflow-wrap:anywhere}
        .bell-detail,.bell-time{grid-column:2;font-size:.78rem;color:#7b8794}
        .bell-empty{padding:1.4rem 1rem;text-align:center;color:#7b8794;font-size:.9rem}
        header .bell-foot{display:block;text-align:center;padding:.65rem;font-size:.85rem;border-top:1px solid #eee;margin:0}
        .bell-tag{align-self:start;font-size:.7rem;font-weight:600;border-radius:999px;padding:.1rem .55rem;background:#e4e7eb;color:#52606d;white-space:nowrap}
        .bell-tag.assigned{background:#dbe8ff;color:#1d4e9e}
        .bell-tag.completed{background:#cdeede;color:#0b5b3a}
        .bell-tag.reminder{background:#fff1d6;color:#8a5200}
        .bell-tag.profile{background:#ece9ff;color:#4a3fb0}
        /* Module colours (user's request): Support Desk notifications are blue, CRM notifications are pink. */
        .bell-tag.mod-support{background:#dbe8ff;color:#1d4e9e}
        .bell-tag.mod-crm{background:#fde4ee;color:#a61e4d}
        .bell-item.mod-support:hover{background:#f1f6ff}
        .bell-item.mod-support.unread{background:#eaf2ff;box-shadow:inset 3px 0 0 #1d6fc4}
        .bell-item.mod-crm:hover{background:#fff6fa}
        .bell-item.mod-crm.unread{background:#ffeef5;box-shadow:inset 3px 0 0 #c2255c}
        .bell-toast{position:fixed;right:1.5rem;bottom:1.5rem;max-width:360px;background:#1d4e9e;color:#fff;padding:.8rem 1.1rem;border-radius:10px;box-shadow:0 10px 30px #0004;font-size:.9rem;z-index:70;text-decoration:none;display:block}
        .bell-toast:hover{background:#1a4285}
        .bell-toast.reminder{background:#1d4e9e;border-left:5px solid #f0a23b}
        .bell-toast.mod-support,.bell-toast.mod-support.reminder{background:#1d4e9e}
        .bell-toast.mod-support:hover{background:#1a4285}
        .bell-toast.mod-crm,.bell-toast.mod-crm.reminder{background:#a61e4d}
        .bell-toast.mod-crm:hover{background:#8f1a43}
        .bell-toast small{display:block;opacity:.8;margin-top:.15rem;font-size:.78rem}
        .bell-toast[hidden]{display:none}
        /* Dashboards: hero, stat cards, panels, breakdown bars (admin/dashboard, agent/dashboard) */
        .dash-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem 2rem;flex-wrap:wrap;margin:.2rem 0 1.4rem}
        .dash-eyebrow{font-size:.78rem;font-weight:600;letter-spacing:.09em;text-transform:uppercase;color:#7b8794;min-height:1em}
        .dash-hero h2{margin:.25rem 0 .1rem;font-size:1.45rem;letter-spacing:-.015em;color:#1F1A5C}
        .dash-sub{margin:0;color:#52606d}
        .dash-actions{display:flex;gap:.5rem;flex-wrap:wrap}
        .dash-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));gap:1rem}
        .dstat{display:flex;align-items:center;gap:.95rem;background:#fff;border:1px solid #e8eaf0;border-radius:14px;padding:1rem 1.1rem;text-decoration:none;color:inherit;box-shadow:0 1px 2px #1f1a5c0f;transition:transform .12s,box-shadow .12s,border-color .12s}
        a.dstat:hover{transform:translateY(-2px);box-shadow:0 8px 22px #1f1a5c1a;border-color:#cfc9f7}
        .dstat-ico{flex:0 0 46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center}
        .dstat-body{display:flex;flex-direction:column;min-width:0}
        .dstat-n{font-size:1.85rem;font-weight:700;line-height:1.05;letter-spacing:-.02em}
        .dstat-l{font-size:.88rem;font-weight:600;color:#3e4c59;margin-top:.15rem}
        .dstat-h{font-size:.76rem;color:#7b8794}
        .tone-brand .dstat-ico{background:#ece9ff;color:#5B4BDB}
        .tone-info .dstat-ico{background:#e1efff;color:#1d6fc4}
        .tone-good .dstat-ico{background:#e1f5ea;color:#0b7a4b}
        .tone-warn .dstat-ico{background:#fff1d6;color:#b26b00}
        .tone-bad .dstat-ico{background:#fde8e8;color:#c0291e}
        .tone-warn .dstat-n{color:#b26b00}
        .tone-bad .dstat-n{color:#c0291e}
        .dash-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:1rem;align-items:start;margin-top:1rem}
        .dash-col,.dash-side{display:flex;flex-direction:column;gap:1rem;min-width:0}
        @media (max-width:1100px){.dash-grid{grid-template-columns:minmax(0,1fr)}}
        .panel{background:#fff;border:1px solid #e8eaf0;border-radius:14px;padding:1.2rem 1.3rem;box-shadow:0 1px 2px #1f1a5c0f;min-width:0}
        .panel-head{display:flex;justify-content:space-between;align-items:flex-start;gap:1rem;margin-bottom:.2rem}
        .panel-title{margin:0;font-size:1.02rem;color:#1f2933}
        .panel-sub{font-size:.82rem;color:#7b8794;margin-top:.1rem}
        .count-chip{display:inline-block;white-space:nowrap;font-size:.78rem;font-weight:600;border-radius:999px;padding:.2rem .7rem;background:#e4e7eb;color:#52606d}
        .count-chip.warn{background:#fff1d6;color:#9a5b00}
        .count-chip.good{background:#e1f5ea;color:#0b7a4b}
        .count-chip.info{background:#e1efff;color:#1d4e9e}
        .legend{font-size:.8rem;color:#7b8794;white-space:nowrap}
        .legend-dot{display:inline-block;width:.65rem;height:.65rem;border-radius:3px;margin:0 .25rem 0 .7rem;vertical-align:baseline}
        .dbars{display:flex;flex-direction:column;gap:.55rem;margin-top:1rem}
        .dbar{display:grid;grid-template-columns:5.2rem minmax(0,1fr) 2.2rem;align-items:center;gap:.7rem;text-decoration:none;color:inherit;border-radius:8px;padding:.15rem .3rem;margin:0 -.3rem}
        a.dbar:hover{background:#f6f5ff}
        .dbar-label{font-size:.86rem;color:#3e4c59}
        .dbar-track{height:10px;border-radius:5px;background:#eef0f3;overflow:hidden}
        .dbar-fill{display:block;height:100%;border-radius:5px;min-width:4px}
        .dbar-n{font-size:.88rem;font-weight:600;text-align:right}
        /* Dashboard look (Support and CRM dashboards, user's request "professional"): a gradient banner header (data-banner),
           cards with a colour accent, softer panels and a short entrance animation (none with prefers-reduced-motion). */
        /* The header stays in normal colours (user: the gradient banner looked ugly): a white card, dark text, the usual buttons. */
        .dash-hero[data-banner]{align-items:center;margin:.5rem 0 .9rem;padding:.8rem 1.2rem;border-radius:14px;background:#fff;border:1px solid #eceef5;box-shadow:0 1px 3px #1f1a5c0d,0 12px 28px -20px #1f1a5c40}
        .dash-hero[data-banner] .btn{border-radius:10px;font-weight:600;padding:.42rem .9rem;font-size:.86rem}
        .dash-hero[data-banner] h2{font-size:1.25rem;margin:.1rem 0 0}
        .dash-hero[data-banner] .dash-sub{font-size:.88rem}
        .dash-hero[data-banner] .dash-eyebrow{font-size:.7rem}
        main:has(.dash-hero[data-banner]) .dash-stats{gap:.75rem}
        main:has(.dash-hero[data-banner]) .dstat{padding:.7rem .9rem;gap:.75rem}
        main:has(.dash-hero[data-banner]) .dstat-n{font-size:1.5rem}
        main:has(.dash-hero[data-banner]) .panel{padding:.95rem 1.1rem}
        main:has(.dash-hero[data-banner]) .dash-grid{gap:.75rem;margin-top:.75rem}
        .hero-pills{display:flex;flex-wrap:wrap;gap:.45rem;margin-top:.8rem}
        .hero-pill{display:inline-flex;align-items:center;gap:.4rem;padding:.3rem .75rem;border-radius:999px;background:#f3f4f8;color:#3e4c59;font-size:.8rem;font-weight:600;text-decoration:none;border:1px solid #e3e7ef}
        a.hero-pill:hover{background:#eceef5}
        .hero-pill i{width:8px;height:8px;border-radius:50%;background:var(--d,#fff)}
        main:has(.dash-hero[data-banner]) .dstat{position:relative;overflow:hidden;border-radius:16px;border-color:#eceef5;box-shadow:0 1px 3px #1f1a5c0d,0 10px 24px -16px #1f1a5c33}
        main:has(.dash-hero[data-banner]) .dstat::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:currentColor;opacity:.0}
        main:has(.dash-hero[data-banner]) .dstat.tone-brand::before{background:linear-gradient(90deg,#5B4BDB,#8b7cf6);opacity:1}
        main:has(.dash-hero[data-banner]) .dstat.tone-info::before{background:linear-gradient(90deg,#1d6fc4,#4fa3f7);opacity:1}
        main:has(.dash-hero[data-banner]) .dstat.tone-good::before{background:linear-gradient(90deg,#0b7a4b,#34c38f);opacity:1}
        main:has(.dash-hero[data-banner]) .dstat.tone-warn::before{background:linear-gradient(90deg,#b26b00,#f5b041);opacity:1}
        main:has(.dash-hero[data-banner]) .dstat.tone-bad::before{background:linear-gradient(90deg,#c0291e,#f06a5f);opacity:1}
        main:has(.dash-hero[data-banner]) .dstat-ico{flex-basis:40px;height:40px;border-radius:11px}
        main:has(.dash-hero[data-banner]) .panel{border-radius:16px;border-color:#eceef5;box-shadow:0 1px 3px #1f1a5c0d,0 12px 28px -20px #1f1a5c40}
        main:has(.dash-hero[data-banner]) .panel-title{font-size:1.05rem;font-weight:700;color:#1F1A5C}
        @keyframes dashIn{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
        main:has(.dash-hero[data-banner]) :is(.dash-hero,.dstat,.panel){animation:dashIn .5s cubic-bezier(.2,.7,.2,1) both}
        main:has(.dash-hero[data-banner]) .dstat:nth-child(2){animation-delay:.05s}
        main:has(.dash-hero[data-banner]) .dstat:nth-child(3){animation-delay:.1s}
        main:has(.dash-hero[data-banner]) .dstat:nth-child(4){animation-delay:.15s}
        main:has(.dash-hero[data-banner]) .dstat:nth-child(5){animation-delay:.2s}
        main:has(.dash-hero[data-banner]) .panel{animation-delay:.12s}
        @media (prefers-reduced-motion:reduce){main:has(.dash-hero[data-banner]) :is(.dash-hero,.dstat,.panel){animation:none}}
        @media (max-width:640px){.dash-hero[data-banner]{padding:1.1rem 1.1rem;border-radius:16px}}
        .feed-row{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.75rem 0;border-bottom:1px solid #f0f0f3;color:inherit;text-decoration:none}
        .feed-row:last-of-type{border-bottom:0}
        a.feed-link:hover{background:#faf9ff}
        .feed-main{min-width:0;overflow-wrap:anywhere}
        /* Left sidebar (partials/sidebar, js/sidebar.js): always visible beside the content, sticks while scrolling */
        .app-body{display:flex;align-items:flex-start;flex:1 0 auto;width:100%}
        .app-body > main{flex:1 1 0;min-width:0}
        /* 88px rail: a little wider than the header logo column (72px) so the tiles have room */
        /* The sidebar scrolls on its own and never moves the page (overscroll-behavior; sidebar.js also keeps the wheel in it). */
        .side-menu{position:sticky;top:56px;max-height:calc(100vh - 56px);overflow-y:auto;overscroll-behavior:contain;overflow-x:hidden;scrollbar-width:none;background:#f9fbff;border-right:1px solid #e3e9f5;box-sizing:border-box;flex:0 0 88px;width:88px;padding:.6rem 0;align-self:flex-start;display:flex;flex-direction:column;align-items:center;gap:.35rem;z-index:40}
        /* The rail never moves while scrolling: the sticky box is only as tall as its buttons (a full-height one gets pushed up
           by the footer at the end of the page), and .app-body paints the full-height strip behind it. */
        .app-body:has(> .side-menu){background:linear-gradient(#e3e9f5,#e3e9f5) calc(var(--side-w) - 1px) 0/1px 100% no-repeat,linear-gradient(#f9fbff,#f9fbff) 0 0/var(--side-w) 100% no-repeat}
        :root{--side-w:210px}
        html.side-collapsed{--side-w:88px}
        button.side-link{border:0;background:none;font:inherit;padding-left:0;padding-right:0;cursor:pointer}
        /* The rail is narrow, but its icons are the same size as the module logos in the panel (44px) */
        .side-menu > .side-link,.side-group > summary{width:78px;padding:.35rem 0;gap:.2rem}
        .side-menu > .side-link .side-ico,.side-group > summary .side-ico{width:44px;height:44px;border-radius:14px}
        .side-menu > .side-link .side-ico svg,.side-group > summary .side-ico svg{width:24px;height:24px}
        .side-menu > .side-link .side-label,.side-group > summary .side-label{font-size:.72rem}
        .side-link.side-modules{--c:#0b7285;--bg:#dff4f7}
        /* Modules: a <details> like Tickets. Its button stays pinned at the top of the rail while the rail scrolls. */
        .side-menu > *{flex-shrink:0}
        .side-menu::-webkit-scrollbar{display:none}   /* the rail scrolls with the wheel or a swipe, no scrollbar */
        .side-modules-group{width:100%}
        /* Pinned Modules button: a full-width, fully opaque bar so the entries scroll cleanly under it (no overlap showing through) */
        .side-modules-group > summary{position:sticky;top:0;z-index:5;width:100%;border-radius:0;background:#f9fbff;box-shadow:0 6px 8px -6px #12307a2e}
        .side-modules-group > summary.side-link:hover,.side-modules-group[open] > summary{background:#f9fbff;box-shadow:0 6px 8px -6px #12307a2e}
        .side-modules-group .side-list{position:relative;z-index:1}
        .side-group{position:relative}
        /* Tickets and Modules are separate sections of the rail, each with a small title and a line between them */
        .side-section{display:flex;flex-direction:column;align-items:center;gap:.2rem;width:100%;padding-bottom:.45rem;border-bottom:1px solid #dbe4f5}
        .side-sec-title{font-size:.62rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#7b8794}
        @media (max-width:860px){.side-section{flex-direction:row;width:auto;border-bottom:0;padding:0}.side-sec-title{display:none}}
        .side-fold{align-self:flex-end;display:flex;align-items:center;justify-content:center;width:28px;height:28px;margin:0 .45rem -.2rem 0;padding:0;border:1px solid #dbe4f5;border-radius:8px;background:#fff;color:#12307a;cursor:pointer}
        .side-fold:hover{background:#eef2fb}
        .side-fold svg{transition:transform .2s}
        html.side-collapsed .side-fold{align-self:center;margin-right:0}
        html.side-collapsed .side-fold svg{transform:rotate(180deg)}
        @media (max-width:860px){.side-fold{display:none}}
        /* Module search above the modules (partials/sidebar, js/sidebar.js), beside the fold button */
        .side-top{display:flex;align-items:center;align-self:stretch;margin:.1rem .55rem .35rem}
        /* the search box takes the whole row (user: make it bigger) */
        .side-find{flex:1;min-width:0;display:flex;align-items:center;gap:.5rem;height:38px;padding:0 .7rem;border:1px solid #dbe4f5;border-radius:11px;background:#fff;color:#7b8794;cursor:text;box-shadow:0 1px 3px #12307a0f;transition:border-color .15s,box-shadow .15s}
        .side-find:focus-within{border-color:#5B4BDB;box-shadow:0 0 0 3px #5b4bdb22;color:#5B4BDB}
        .side-find svg{flex:none;width:16px;height:16px}
        .side-find input{flex:1;min-width:0;width:100%;height:100%;padding:0;border:0;background:none;outline:none;font:inherit;font-size:.88rem;color:#1f2933}
        /* The fold button sits on the sidebar's top corner, half over its right edge (user's drawing). Fixed, because the
           sidebar scrolls inside itself and would clip anything sticking out; it follows --side-w as the rail folds. */
        @media (min-width:861px){
            .side-top .side-fold{position:fixed;top:calc(56px + 1.05rem);left:calc(var(--side-w) - 14px);z-index:46;flex:none;width:28px;height:28px;margin:0;border-radius:50%;box-shadow:0 2px 8px #12307a2e;transition:left .26s cubic-bezier(.4,0,.2,1),background .15s}
            .side-top .side-fold svg{width:14px;height:14px}
            .side-top{margin-right:1.15rem}   /* room for the corner button */
        }
        .side-find input::placeholder{color:#9aa5b1}
        .side-none{margin:.6rem .9rem;color:#7b8794;font-size:.8rem}
        .side-none[hidden]{display:none}
        .side-miss{display:none!important}
        /* while searching every matching module shows its matching items, whatever its open state */
        .side-menu.side-searching .side-item:not(.side-miss) > .side-fly{display:flex}
        .side-menu.side-searching .side-fly-head{display:none}
        /* logos only: just the fold button (the rail widens with the box when the pointer is on it) */
        @media (min-width:861px){
            /* logos only: the search is a 38px icon tile like the others (user: the empty row looked wrong); a click
               focuses the hidden box, which widens the rail and shows it */
            html.side-collapsed .side-menu:is(:not(.side-wide),.just-folded) .side-top{justify-content:center;margin:.1rem 0 .35rem}
            html.side-collapsed .side-menu:is(:not(.side-wide),.just-folded) .side-find{position:relative;flex:none;width:38px;padding:0;justify-content:center;border-radius:12px}
            html.side-collapsed .side-menu:is(:not(.side-wide),.just-folded) .side-find input{position:absolute;inset:0;opacity:0;cursor:pointer}
        }
        @media (max-width:860px){.side-top{margin:0 .3rem .5rem}.side-find{height:38px}}
        .side-list{width:100%;display:flex;flex-direction:column;gap:.15rem}
        .side-item{position:relative;display:flex;flex-direction:column;align-items:center;width:100%}
        .side-entry{width:78px;display:flex;flex-direction:column;align-items:center;gap:.15rem;padding:.25rem 0;border:0;border-radius:12px;background:none;font:inherit;color:#3e4c59;cursor:pointer;transition:background .15s}
        .side-entry .side-label{overflow-wrap:anywhere}
        .side-entry:hover{background:#fff}
        a.side-entry{text-decoration:none}
        a.side-entry.on{background:#fff;box-shadow:0 2px 10px #12307a2e,0 0 0 1px #dbe4f5}
        .side-entry:focus-visible{outline:2px solid #5B4BDB;outline-offset:1px}
        .side-item.open > .side-entry{background:#fff;box-shadow:0 2px 10px #12307a2e,0 0 0 1px #dbe4f5}
        .side-entry.on .side-label,.side-item.open > .side-entry .side-label{color:#1F1A5C;font-weight:700}
        /* A module's child items, right UNDER it: shown while the pointer is on the module, kept open (pinned) after a click on
           it until it is clicked again (public/js/sidebar.js toggles .open) */
        .side-fly{display:none;flex-direction:column;align-items:center;gap:.1rem;width:100%;margin:.1rem 0 .3rem;padding:.2rem 0}
        .side-item.open > .side-fly{display:flex}   /* open by default; a double click on the module closes it (no hover reveal: it would undo the closing) */
        .side-entry{user-select:none;-webkit-user-select:none}
        .side-row{--c:#12307a;--bg:#e6ecf8;position:relative;display:flex;flex-direction:column;align-items:center;border-radius:12px;text-decoration:none;transition:background .15s}
        .side-row .side-ico{color:var(--c);background:var(--bg)}
        .side-row:hover{background:#ffffffb3}
        .side-row.active{background:#fff;box-shadow:0 2px 10px #12307a14}
        .side-row.active .side-ico{background:var(--c);color:#fff}
        .side-row.active .side-label{color:var(--c);font-weight:700}
        .side-fly .side-row{width:78px;padding:.2rem 0;gap:.1rem}
        .side-fly .side-dash{display:none}
        @media (max-width:860px){.side-fly .side-dash{display:flex}}
        .side-fly-head{width:100%;margin:.35rem 0 .1rem;text-align:center;font-size:.6rem;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#9aa5b1}
        .side-fly .side-link{width:78px;padding:.2rem 0;gap:.1rem}
        .side-fly .side-ico{width:34px;height:34px;border-radius:10px}
        .side-fly .side-ico svg{width:20px;height:20px}
        .side-fly .side-label{font-size:.68rem}
        .side-fly .side-link.active::before{display:none}
        /* Wide screens: the sidebar is OPEN (180px, full names in rows) unless folded to logos only (88px) with its fold button
           (html.side-collapsed, localStorage crc-side-collapsed; user's request). Logos and icons keep the SAME size in both forms. */
        @media (min-width:861px){
            .side-menu{transition:flex-basis .2s ease,width .2s ease;flex-basis:var(--side-w);width:var(--side-w)}
            html:not(.side-collapsed) .side-menu .side-sec-title,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-sec-title{align-self:flex-start;padding-left:.9rem}
            html:not(.side-collapsed) .side-menu .side-entry,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-entry{flex-direction:row;justify-content:flex-start;width:calc(100% - .8rem);padding:.25rem .45rem;gap:.55rem;text-align:left}
            html:not(.side-collapsed) .side-menu .side-entry .side-label,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-entry .side-label{font-size:.88rem}
            html:not(.side-collapsed) .side-menu .side-fly,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly{align-items:stretch;padding-left:1.1rem;box-sizing:border-box;gap:0}
            html:not(.side-collapsed) .side-menu .side-fly :is(.side-link,.side-row),html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly :is(.side-link,.side-row){flex-direction:row;justify-content:flex-start;width:auto;margin-right:.4rem;padding:.15rem .4rem;gap:.5rem}
            html:not(.side-collapsed) .side-menu .side-fly .side-label,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly .side-label{font-size:.82rem}
            html:not(.side-collapsed) .side-menu .side-fly-head,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly-head{text-align:left;padding-left:.4rem}
            /* Folded: logos only; with the pointer on it the rail widens and shows every name, the same rows as the open
               sidebar (user's request)... */
            html.side-collapsed .side-menu:not(.side-wide) :is(.side-label,.side-fly-head),html.side-collapsed .side-menu.just-folded :is(.side-label,.side-fly-head){display:none}
            html.side-collapsed .side-menu{position:sticky;z-index:45;transition:flex-basis .26s cubic-bezier(.4,0,.2,1),width .26s cubic-bezier(.4,0,.2,1);will-change:width}
            /* Smooth opening: a short hover-intent delay (not when closing), and the names fade in once there is room for them. */
            html.side-collapsed .side-menu.side-hot:not(.just-folded){transition-delay:.09s}
            html.side-collapsed .side-menu.side-hot:not(.just-folded) :is(.side-label,.side-fly-head,.side-sec-title){animation:side-name-in .22s ease .17s both}
            @keyframes side-name-in{from{opacity:0;transform:translateX(-6px)}to{opacity:1;transform:none}}
            @media (prefers-reduced-motion:reduce){html.side-collapsed .side-menu,html.side-collapsed .side-menu :is(.side-label,.side-fly-head,.side-sec-title){transition:none!important;animation:none!important}}
            /* ...and PUSHES the page aside (user: opening over the page cut it off). The page column and the background
               strip follow --side-w. */
            html.side-collapsed:has(.side-menu.side-hot:not(.just-folded)){--side-w:210px}
            html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fold{align-self:flex-end;margin-right:.45rem}
        }
        /* Narrow screens (the rail is a row on top): the child items drop down as a card under the module, only when pinned */
        @media (max-width:860px){
            .side-item:hover > .side-fly{display:none}
            .side-item.open > .side-fly{display:flex;position:absolute;top:100%;left:50%;transform:translateX(-50%);z-index:60;width:200px;align-items:stretch;padding:.35rem;background:#fff;border:1px solid #e3e9f5;border-radius:12px;box-shadow:0 12px 30px #12307a33}
            .side-fly :is(.side-link,.side-row){flex-direction:row;justify-content:flex-start;width:auto;padding:.35rem .6rem;gap:.6rem}
        }
        .side-section + .side-section{padding-top:.35rem}
        .side-modules-sec{border-bottom:0}
        .side-soon{opacity:.55;cursor:default}
        .side-soon:hover .side-ico{transform:none;box-shadow:none}
        /* Tickets: a <details>; its statuses drop down in the rail, right under the button; tiles the SAME size as the module tiles */
        .side-group{display:flex;flex-direction:column;align-items:center}
        .side-group > summary{list-style:none;cursor:pointer;user-select:none}
        .side-group > summary::-webkit-details-marker{display:none}
        .side-group[open] > summary{background:#fff;box-shadow:0 2px 10px #12307a14}
        .side-sub{display:flex;flex-direction:column;align-items:center;gap:.15rem;margin-top:.3rem;padding-top:.35rem;border-top:1px solid #dbe4f5}
        .side-sub .side-link{width:78px;padding:.25rem 0;gap:.15rem}
        .side-sub .side-ico{width:44px;height:44px;border-radius:14px}
        .side-sub .side-ico svg{width:24px;height:24px}
        .side-sub .side-label{font-size:.72rem}
        .side-sub .side-link.active::before{display:none}
        .module-logo{display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:14px;color:#fff;transition:transform .15s}
        /* The "Recent" panel behind the header logo (partials/recent): visited pages as chips in one row */
        /* The slide-out strip under the navbar (used by the "Recent" panel behind the header logo, a native popover) */
        .side-panel{position:fixed;inset:56px 0 auto 0;width:auto;margin:0;border:0;border-bottom:1px solid #e3e9f5;border-radius:0 0 12px 0;padding:.25rem .9rem;background:#fff;color:inherit;max-height:calc(100vh - 56px);overflow:hidden;box-shadow:0 8px 18px #12307a1f;clip-path:inset(0 0 100% 0);transition:clip-path .28s ease,overlay .28s allow-discrete,display .28s allow-discrete;z-index:60}
        .side-panel:popover-open{display:flex;align-items:center;gap:1rem;clip-path:inset(0 0 -40px 0)}
        @starting-style{.side-panel:popover-open{clip-path:inset(0 0 100% 0)}}
        .side-panel-head{flex:none;color:#1F1A5C;font-size:.76rem}
        .side-panel-head{display:flex;flex-direction:column;align-items:flex-start;gap:.15rem}
        .recent-tabs{display:inline-flex;padding:2px;border-radius:8px;background:#e9edf7}
        .recent-tabs button{padding:.1rem .45rem;border:0;border-radius:6px;background:none;color:#52606d;font:inherit;font-size:.68rem;font-weight:600;cursor:pointer;white-space:nowrap}
        .recent-tabs button.on{background:#fff;color:#1F1A5C;box-shadow:0 1px 3px #12307a22}
        .recent-tabs button[data-recent-tab=crm].on{color:#b0267a}
        .recent-home-crm{background:#D6336C;border-color:#D6336C}
        .recent-home-crm:hover{background:#b0267a}
        .recent-home[hidden]{display:none}
        #recent-panel{left:0}   /* right under the logo, so the pointer can move straight down into it */
        .recent-row{flex:1;min-width:0;display:flex;align-items:center;gap:.45rem;overflow-x:auto;padding:.2rem 0;scrollbar-width:thin}
        .recent-list{display:flex;gap:.5rem}
        .recent-item{flex:none;max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;border:1px solid #e3e9f5;border-radius:999px;padding:.28rem .75rem;font-size:.76rem;font-weight:600;color:#12307a;background:#f5f8ff;text-decoration:none}
        .recent-item:hover{background:#e6ecf8}
        .recent-list .recent-item{display:flex;flex-direction:column;border-radius:9px;padding:.12rem .6rem;line-height:1.2}
        .recent-item span{overflow:hidden;text-overflow:ellipsis}
        .recent-item small{font-size:.62rem;font-weight:500;color:#7b8794}
        .recent-home{background:#1F1A5C;border-color:#1F1A5C;color:#fff}
        .recent-home:hover{background:#2a2380}
        /* One tile per status, in that status's colour (same as the table pills): soft tile + coloured icon, a count badge,
           a label under it. Hover lifts it; the active one is filled with a white icon and a bar on the left. */
        .side-link{--c:#12307a;--bg:#e6ecf8;position:relative;display:flex;flex-direction:column;align-items:center;gap:.28rem;width:88px;padding:.45rem 0 .5rem;border-radius:12px;text-decoration:none;transition:background .15s}
        .side-link.st-open{--c:#1d6fc4;--bg:#e1efff}
        .side-link.st-in_progress{--c:#5B4BDB;--bg:#ece9ff}
        .side-link.st-waiting{--c:#b26b00;--bg:#fff1d6}
        .side-link.st-resolved{--c:#0b7a4b;--bg:#e1f5ea}
        .side-ico{position:relative;display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:14px;color:var(--c);background:var(--bg);transition:transform .15s,box-shadow .15s,background .15s,color .15s}
        .side-label{font-size:.72rem;font-weight:600;line-height:1.15;text-align:center;color:#3e4c59}
        .side-link:hover,.side-link:has(+ .side-panel:popover-open){background:#ffffffb3}
        .side-link:hover .side-ico,.side-link:focus-visible .side-ico{transform:translateY(-2px);box-shadow:0 6px 14px #12307a26}
        .side-link:focus-visible{outline:2px solid var(--c);outline-offset:1px}
        .side-link.active{background:#fff;box-shadow:0 2px 10px #12307a14}
        .side-link.active::before{content:"";position:absolute;left:-4px;top:12px;bottom:12px;width:4px;border-radius:0 4px 4px 0;background:var(--c)}
        .side-link.active .side-ico{background:var(--c);color:#fff;box-shadow:0 6px 14px #12307a33}
        .side-link.active .side-label{color:var(--c);font-weight:700}
        /* ONE size for module logos and their child icons (user's request: the two sizes looked uneven). Modules stand out by
           their colour, bold name and white card; child items by a guide line on the left in the open sidebar. */
        .side-menu .module-logo,.side-menu .side-fly .side-ico{width:38px;height:38px;border-radius:12px}
        .side-menu .module-logo svg,.side-menu .side-fly .side-ico svg{width:21px;height:21px}
        .side-menu .module-logo{box-shadow:0 4px 10px #12307a26 !important}
        @media (min-width:861px){
            html:not(.side-collapsed) .side-menu .side-entry,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-entry{padding:.22rem .45rem;gap:.65rem}
            html:not(.side-collapsed) .side-menu .side-fly :is(.side-link,.side-row),html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly :is(.side-link,.side-row){padding:.22rem .45rem;gap:.65rem;border-radius:12px}
            html:not(.side-collapsed) .side-menu .side-fly,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly{margin:.2rem 0 .4rem 1.3rem;padding:0 0 0 .35rem;width:calc(100% - 1.3rem);border-left:2px solid #e3e9f5}
            html:not(.side-collapsed) .side-menu .side-entry .side-label,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-entry .side-label{font-size:.86rem;font-weight:700;color:#1F1A5C;white-space:nowrap;overflow-wrap:normal;min-width:0;overflow:hidden;text-overflow:ellipsis}
            html:not(.side-collapsed) .side-menu .side-fly .side-label,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly .side-label{font-size:.86rem}
            html:not(.side-collapsed) .side-menu .side-fly-head,html.side-collapsed .side-menu.side-wide:not(.just-folded) .side-fly-head{margin:.45rem 0 .15rem;padding-left:.5rem}
        }
        @media (max-width:860px){.app-body{flex-direction:column}.app-body:has(> .side-menu){background:none}.side-menu{position:sticky;top:56px;max-height:none;align-self:stretch;width:100%;flex:none;flex-direction:row;flex-wrap:wrap;justify-content:center;padding:.7rem 0 .5rem;border-right:0;border-bottom:1px solid #e3e9f5;background:#f5f8ff}.side-link{width:76px}.side-panel{left:0}.side-link.active::before{display:none}}
        /* ---- Phones and tablets. Keep these AFTER the base rules, which they override. ---- */
        .nav-links{display:flex;align-items:center;position:static;inset:auto;width:auto;height:auto;margin:0;padding:0;border:0;background:none;color:inherit;overflow:visible}
        .nav-toggle,.nav-account{display:none}
        /* The header menu now holds only the account items, which move into it under 640px: no menu button above that. */
        @media (min-width:641px){header .nav-toggle{display:none !important}}
        img,video{max-width:100%}
        /* The header links need about 1100px; below that they fold into a menu. Browsers without popover get a scrolling row. */
        @media (max-width:1100px){
            header{padding-right:.75rem;gap:.5rem}
            nav{min-width:0}
            nav a.brand{margin-right:.6rem;flex:none}
            .nav-links{overflow-x:auto}
            @supports selector(:popover-open){
                header .nav-toggle{display:flex;align-items:center;justify-content:center;width:40px;height:40px;padding:0;border:1px solid #6aa7ff;border-radius:10px;background:transparent;color:#fff;cursor:pointer}
                .nav-links{display:none}
                .nav-links:popover-open{display:flex;flex-direction:column;align-items:stretch;gap:.15rem;position:fixed;inset:56px auto auto 0;width:min(300px,100vw);max-height:calc(100vh - 56px);max-height:calc(100dvh - 56px);overflow-y:auto;padding:.5rem;background:#0b1f4d;border-radius:0 0 12px 0;box-shadow:0 14px 30px #0006}
                .nav-links a{margin:0;padding:.7rem .8rem}
            }
        }
        @media (max-width:860px){
            /* Stacked layout: main is as tall as its content (the row layout's zero flex-basis would let the footer cover it) */
            .app-body{align-items:stretch}
            .app-body > main{flex:1 0 auto}
            main{margin:1rem auto}
            /* Header: the search box gives up its width so the icons on the right never sit on top of it (they did at 360px) */
            header nav{flex:1 1 auto;min-width:0}
            header .hright{flex:none}
            .gsearch{min-width:0}
            .side-menu{padding:.35rem 0}
            .side-menu > .side-link.side-modules{position:relative;top:auto;margin-top:0;padding-top:.35rem;background:none}
            .side-menu{overflow:visible}
            .side-group{position:relative}
            .side-sub{position:absolute;top:calc(100% + 8px);left:50%;transform:translateX(-50%);align-items:stretch;width:180px;max-height:calc(100dvh - 140px);overflow-y:auto;margin:0;padding:.35rem;background:#fff;border:1px solid #e3e9f5;border-radius:12px;box-shadow:0 14px 30px #12307a2e;z-index:45}
            .side-sub .side-link{flex-direction:row;width:auto;gap:.6rem;padding:.4rem .6rem}
            .side-sub .side-label{font-size:.72rem}
            .side-menu > .side-link,.side-group > summary{width:auto;flex-direction:row;gap:.45rem;padding:.25rem .8rem}
            .side-menu > .side-link .side-ico,.side-group > summary .side-ico{width:34px;height:34px;border-radius:10px}
            .side-menu > .side-link .side-label,.side-group > summary .side-label{font-size:.82rem}
        }
        /* Phones and tablets (user's request): no module row on top of the page and no card floating over it. The sidebar is
           a drawer that slides in from the left (button .side-open beside the logo, public/js/sidebar.js); a module's items
           open INSIDE it, under the module. */
        .side-open,.side-scrim{display:none}
        @media (max-width:860px){
            .side-open{display:flex;align-items:center;justify-content:center;position:fixed;left:.9rem;bottom:.9rem;z-index:66;width:52px;height:52px;padding:0;border:0;border-radius:16px;background:linear-gradient(135deg,#5B4BDB,#2f80ed);color:#fff;box-shadow:0 10px 24px #12307a59;cursor:pointer;transition:left .25s ease,transform .15s}
            .side-open:active{transform:scale(.94)}
            html[data-module=crm] .side-open{background:linear-gradient(135deg,#D6336C,#f06292)}
            .side-open .so-close,html.side-drawer-open .side-open .so-menu{display:none}
            html.side-drawer-open .side-open .so-close{display:block}
            /* open: it moves beside the drawer (onto the shaded page), so it never covers the drawer's last items */
            html.side-drawer-open .side-open{left:calc(min(290px,86vw) + .75rem)}
            footer.site{padding-bottom:5rem}
            .side-menu{position:fixed;top:56px;left:0;bottom:0;z-index:65;width:min(290px,86vw);max-height:none;flex-direction:column;flex-wrap:nowrap;justify-content:flex-start;align-items:stretch;padding:.7rem .5rem 1.2rem;background:#fff;border-right:1px solid #e3e9f5;border-bottom:0;overflow-y:auto;overscroll-behavior:contain;box-shadow:12px 0 30px #12307a2e;transform:translateX(-105%);visibility:hidden;transition:transform .25s ease,visibility 0s linear .25s}
            html.side-drawer-open .side-menu{transform:none;visibility:visible;transition:transform .25s ease}
            .side-scrim{display:block;position:fixed;inset:56px 0 0 0;z-index:64;background:#0b1f4d59;opacity:0;pointer-events:none;transition:opacity .25s}
            html.side-drawer-open .side-scrim{opacity:1;pointer-events:auto}
            html.side-drawer-open body{overflow:hidden}
            .side-menu .side-section{flex-direction:column;align-items:stretch;width:100%;padding:0}
            .side-menu .side-sec-title{display:block;align-self:flex-start;margin:0 0 .4rem;padding-left:.6rem}
            .side-menu .side-list{flex-direction:column;align-items:stretch;width:100%}
            .side-menu .side-entry{flex-direction:row;justify-content:flex-start;width:100%;padding:.35rem .6rem;gap:.6rem;text-align:left;box-sizing:border-box}
            .side-menu .side-entry .side-label{font-size:.88rem;font-weight:700;color:#1F1A5C}
            .side-menu .side-item{align-items:stretch}
            .side-item.open > .side-fly{display:flex;align-self:stretch;position:static;transform:none;z-index:auto;width:auto;flex-direction:column;align-items:stretch;gap:0;margin:.2rem 0 .5rem 1.6rem;padding:0 0 0 .35rem;background:none;border:0;border-left:2px solid #e3e9f5;border-radius:0;box-shadow:none}
            .side-menu .side-fly .side-label{font-size:.88rem}
            .side-menu .side-fly-head{text-align:left;padding-left:.6rem}
        }
        @media (max-width:860px) and (prefers-reduced-motion:reduce){.side-menu,.side-scrim,.side-open{transition:none!important}}
        /* Phones: the search box is a search icon; a tap opens it across the whole navbar (user: the squeezed box was
           unusable). CSS only: the invisible input covers the icon, so the tap focuses it. It stays open while it has text. */
        @media (max-width:640px){
            .gsearch{flex:none;width:40px;height:40px;margin-right:.4rem;padding:0;justify-content:center}
            .gsearch .gs-glass{margin:0;color:#fff;pointer-events:none}
            .gsearch input[type=search]{position:absolute;inset:0;width:100%;opacity:0;cursor:pointer}
            .gsearch:is(:focus-within,:has(input[type=search]:not(:placeholder-shown))){position:absolute;top:12px;left:.5rem;right:.5rem;z-index:6;width:auto;padding:0 .5rem 0 .35rem;justify-content:flex-start;background:#12307a;border-color:#ffffff80;box-shadow:0 8px 22px #0007}
            html[data-module=crm] .gsearch:is(:focus-within,:has(input[type=search]:not(:placeholder-shown))){background:#a8285a}
            .gsearch:is(:focus-within,:has(input[type=search]:not(:placeholder-shown))) .gs-glass{margin:0 .45rem 0 .5rem}
            .gsearch:is(:focus-within,:has(input[type=search]:not(:placeholder-shown))) input[type=search]{position:static;opacity:1;cursor:text;font-size:16px}
        }
        @media (max-width:640px){
            html{scroll-padding-top:70px}
            header .hright{gap:.4rem}
            header .hright > .user{display:none}
            @supports selector(:popover-open){
                .nav-account{display:flex;flex-direction:column;gap:.4rem;margin-top:.3rem;padding:.7rem .8rem .3rem;border-top:1px solid #ffffff26;color:#fff;font-size:.9rem}
                .nav-account a{padding:.5rem 0}
                .nav-info{font-size:.82rem;color:#c9d6f5;line-height:1.6;overflow-wrap:anywhere}
                .nav-account button{width:100%;padding:.6rem}
            }
            main,main:has(.grid-skeleton),main:has(.grid-host),main:has(.dash-hero),main:has(.contact-grid){padding:0 .75rem}
            .panel,.log-panel{padding:1rem .9rem}
            .card{padding:1.1rem}
            .dash-hero h2{font-size:1.25rem}
            .dash-stats{grid-template-columns:repeat(2,minmax(0,1fr));gap:.6rem}
            .dstat{flex-direction:column;align-items:flex-start;gap:.5rem;padding:.8rem}
            .dstat-ico{flex:none;width:38px;height:38px}
            .filters > input:not([type=checkbox]),.filters > select,.filters input[name=q]{width:100%}
            /* The grid pager must fit, or "next page" is cut off: drop the "1 to 6 of 20" text */
            .grid-host .ag-paging-panel{justify-content:center;gap:.5rem;padding:0 .25rem}
            .grid-host .ag-paging-row-summary-panel{display:none}
            /* ...and the "Page Size" caption and the first/last arrows, to make room for the size dropdown */
            .grid-host .ag-paging-page-size .ag-label,.grid-host .ag-paging-button[aria-label="First Page"],.grid-host .ag-paging-button[aria-label="Last Page"]{display:none}
            .grid-host .ag-paging-page-size .ag-wrapper{min-width:56px}
            .grid-host .ag-paging-page-summary-panel{margin:0}
            .side-panel{padding:.4rem .6rem}
            .side-panel:popover-open{gap:.6rem}
            .bell-panel{position:fixed;top:68px;left:8px;right:8px;width:auto;max-width:none}
            .bell-toast{left:.75rem;right:.75rem;bottom:4.9rem;max-width:none}   /* above the round modules button */
            dialog.modal,dialog.modal.wide{width:calc(100vw - 1rem);max-width:calc(100vw - 1rem);max-height:calc(100dvh - 1rem);padding:1rem}
            dialog.modal.fm,dialog.modal.fm.wide{padding:0;border-radius:16px}
            .fm .fm-head{padding:.9rem 1rem}.fm .fm-body{padding:1rem 1rem .2rem}.fm .modal-foot{padding:.75rem 1rem}.fm .fm-ic{width:40px;height:40px}
            .hist-top{flex-wrap:wrap;gap:.2rem 1rem}
            .panel-head{flex-wrap:wrap}
            .legend{white-space:normal}
        }
        /* Small phones (320 to 400px): tighter header icons, so the search box keeps some room */
        @media (max-width:400px){
            header{gap:.35rem;padding-left:.6rem;padding-right:.6rem}
            header .hright{gap:.25rem}
            header .bell-btn{width:36px;height:36px}
        }
        /* Touch screens: 16px fields (iOS zooms the page into anything smaller) and finger-sized controls */
        @media (pointer:coarse){
            input,select,textarea,.filters input,.filters select,.f input,.f select,.log-panel input,.log-panel select,.log-panel textarea{font-size:16px!important}
            .btn,.f input:not([type=checkbox]),.f select,.filters input:not([type=checkbox]),.filters select{min-height:42px}
            .grid-host .ag-cell .btn{min-height:36px}
            .modal-x{min-width:42px;min-height:42px}
        }
        /* While a partial refresh is in flight (js/partial.js) */
        html.ajax-busy,html.ajax-busy *{cursor:progress}
        html.ajax-busy [data-region]{opacity:.7;transition:opacity .15s}
    </style>
@if(file_exists(public_path('hot')) || file_exists(public_path('build/manifest.json')))
    <script src="{{ asset('js/grid-size.js') }}"></script>
    {{-- The sidebar's folded (logos only) state, set before the first paint so it never jumps (public/js/sidebar.js toggles it). --}}
    <script>try{if(localStorage.getItem('crc-side-collapsed')==='1'){document.documentElement.classList.add('side-collapsed')}}catch(e){}</script>
    @vite(['resources/js/app.js'])
@endif
@stack('assets')
</head>
<body>
@auth
    <header>
        <nav>
            <a class="brand" href="{{ route(auth()->user()->homeRoute()) }}">
                @include('partials.logo')
            </a>
            @include('partials.global-search')
            {{-- On narrow screens these links fold into a menu (native popover, so it needs no JavaScript). --}}
            <button type="button" class="nav-toggle" popovertarget="nav-links" aria-label="Menu" title="Menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
            </button>
            <div id="nav-links" class="nav-links" popover data-sync>
            {{-- No page links here (user's request): the Support and CRM logos in the sidebar open their dashboards. --}}
            {{-- Phones: the account and log out move from the header bar into the menu. --}}
            <div class="nav-account">
                <span><span id="menu-photo" data-sync>@include('partials.user-avatar', ['class' => 'u-ava', 'user' => auth()->user()])</span> <span id="menu-name" data-sync>{{ auth()->user()->full_name }}</span><span class="badge">{{ auth()->user()->role }}</span></span>
                <span id="menu-info" class="nav-info" data-sync>{{ auth()->user()->email }}<br>{{ auth()->user()->phone ?: 'Phone not set' }}<br>{{ auth()->user()->birthday() ? 'Born '.auth()->user()->birthday() : 'Date of birth not set' }}</span>
                <a data-me-open="view" href="{{ route('account.show') }}">My profile</a>
                <form method="POST" action="{{ route('logout') }}" class="who" data-no-ajax>
                    @csrf
                    <button type="submit">Log out</button>
                </form>
            </div>
            </div>
        </nav>
        <div class="hright">
            {{-- The calendar lives beside the bell as an icon (not in the text menu). --}}
            {{-- On CRM pages the calendar and the bell are the CRM's own (its tasks, meetings, calls and notifications). --}}
            <a class="bell-btn cal-btn {{ request()->routeIs($inCrm ? 'crm.calendar.*' : 'calendar.*') ? 'active' : '' }}" href="{{ route($inCrm ? 'crm.calendar.index' : 'calendar.index') }}" title="{{ $inCrm ? 'CRM calendar' : 'Calendar' }}" aria-label="{{ $inCrm ? 'CRM calendar' : 'Calendar' }}">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/></svg>
            </a>
            @include('partials.notification-bell', ['crmBell' => $inCrm])
            {{-- Setup (gear): the app's settings in cards, see SetupController. --}}
            <a class="bell-btn cal-btn {{ request()->routeIs('setup') ? 'active' : '' }}" href="{{ route('setup') }}" title="Setup" aria-label="Setup">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 1 1-2.83 2.83l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 1 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 1 1-2.83-2.83l.06-.06A1.65 1.65 0 0 0 4.68 15a1.65 1.65 0 0 0-1.51-1H3a2 2 0 1 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 1 1 2.83-2.83l.06.06A1.65 1.65 0 0 0 9 4.68a1.65 1.65 0 0 0 1-1.51V3a2 2 0 1 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 1 1 2.83 2.83l-.06.06A1.65 1.65 0 0 0 19.4 9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 1 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
            </a>
            {{-- Photo and name; the account menu opens under them (links close it, see public/js/profile.js). --}}
            @php($me = auth()->user())
            <div class="user">
                <button type="button" class="user-btn" popovertarget="user-menu" title="Account menu">
                    <span id="who-photo" data-sync>@include('partials.user-avatar', ['class' => 'u-ava', 'user' => $me])</span>
                    <span class="user-name" id="who-name" data-sync>{{ $me->full_name }}</span>
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 9l6 6 6-6"/></svg>
                </button>
                <div id="user-menu" class="user-menu" popover>
                    <div id="menu-card" data-sync>
                        <div class="um-head">
                            @include('partials.user-avatar', ['class' => 'u-ava big', 'user' => $me])
                            <div><b>{{ $me->full_name }}</b><span class="um-role">{{ $me->isAdmin() ? 'Administrator' : 'Support agent' }}</span><span class="badge">{{ $me->role }}</span></div>
                        </div>
                        <dl class="um-info">
                            <dt>Email</dt><dd>{{ $me->email }}</dd>
                            <dt>Phone</dt><dd>{{ $me->phone ?: 'Not set' }}</dd>
                            <dt>Date of birth</dt><dd>{{ $me->birthday() ?? 'Not set' }}</dd>
                        </dl>
                    </div>
                    <div class="um-links">
                        {{-- Where those details are set. --}}
                        <a href="{{ route('account.show') }}" data-me-open="view"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 12a4 4 0 1 0 0-8 4 4 0 0 0 0 8M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>My profile</a>
                    </div>
                    <form method="POST" action="{{ route('logout') }}" class="um-out" data-no-ajax>
                        @csrf
                        <button type="submit"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/></svg>Log out</button>
                    </form>
                </div>
            </div>
        </div>
    </header>
    {{-- Phones: the shaded page behind the open sidebar drawer; a tap on it closes the drawer. --}}
    <div class="side-scrim" data-side-close aria-hidden="true"></div>
    {{-- Phones and tablets: a round button at the bottom left opens the sidebar drawer (user: not in the navbar); it turns
         into a close button while the drawer is open. A swipe in from the left edge opens it too (public/js/sidebar.js). --}}
    <button type="button" class="side-open" aria-controls="side-menu" aria-expanded="false" aria-label="Open the modules menu" title="Modules">
        <svg class="so-menu" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
        <svg class="so-close" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" aria-hidden="true"><path d="M6 6l12 12"/><path d="M18 6L6 18"/></svg>
    </button>
    @include('partials.recent')
@endauth
{{-- Signed-in pages: the left sidebar and the content side by side. <main> stays the element partial.js swaps. --}}
<div class="app-body">
@auth
    @include('partials.sidebar')
@endauth
<main>@auth @include('partials.breadcrumbs') @endauth @yield('content')</main>
</div>
{{-- Which module's colours the page wears. The name is the CONTENT (partial.js copies only innerHTML of data-sync
     elements, never attributes); sidebar.js copies it to <html data-module> after in-place navigation. --}}
<span id="module-theme" data-sync hidden>{{ $crmTheme ? 'crm' : 'support' }}</span>
<footer class="site">
    <div class="f-row">
        <div class="f-brand">
            @include('partials.logo', ['class' => 'f-logo', 'decorative' => true])
            <div class="f-text">
                <div class="f-tag">Every client, ticket and conversation in one place.</div>
                <span class="f-copy">&copy; {{ date('Y') }} {{ config('crc.company_name') }}. All rights reserved.</span>
            </div>
        </div>
    </div>
</footer>
<script src="{{ asset('js/partial.js') }}" defer></script>
<script src="{{ asset('js/footer.js') }}" defer></script>
@auth
    <script src="{{ asset('js/notifications.js') }}" defer></script>
    <script src="{{ asset('js/sidebar.js') }}" defer></script>
    <script src="{{ asset('js/search.js') }}" defer></script>
    <script src="{{ asset('js/recent.js') }}" defer></script>
    <script src="{{ asset('js/pins.js') }}" defer></script>
    {{-- "My profile" over the current page: filled from /account. --}}
    <script id="me-js" src="{{ asset('js/profile.js') }}" data-url="{{ route('account.show') }}" defer></script>
@endauth
</body>
</html>
