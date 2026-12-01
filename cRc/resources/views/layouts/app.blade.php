<!DOCTYPE html>
<html lang="en">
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
        header{position:sticky;top:0;z-index:50;flex-shrink:0;background:linear-gradient(90deg,#0b1f4d 0%,#12307a 55%,#1F1A5C 100%);color:#1F1A5C;padding:0 1.5rem 0 .75rem;height:65px;display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid;border-image:linear-gradient(90deg,#00b4d8,#2f80ed,#5B4BDB) 1}
        header .who{font-size:.9rem;color:#fff}
        .user-btn{display:flex;align-items:center;gap:.45rem;background:transparent;border:0;color:#fff;font:inherit;font-size:.9rem;cursor:pointer;border-radius:999px;padding:.2rem .6rem .2rem .25rem;margin-left:.4rem;transition:background .15s}
        .user-btn:hover{background:#ffffff26}
        .u-ava{display:inline-flex;align-items:center;justify-content:center;flex:0 0 36px;width:36px;height:36px;border-radius:50%;overflow:hidden;background:#e4e8fb;color:#2b2f77;font-weight:700;font-size:.85rem;vertical-align:middle}
        .u-ava.big{flex-basis:52px;width:52px;height:52px;font-size:1.15rem}
        .u-ava img,.avatar.has-photo img{width:100%;height:100%;object-fit:cover;border-radius:50%}
        .user-menu{position:fixed;inset:70px 12px auto auto;margin:0;width:min(320px,calc(100vw - 24px));max-height:calc(100dvh - 84px);overflow-y:auto;border:1px solid #e8eaf0;border-radius:10px;padding:1rem 1.1rem;background:#fff;color:#3e4a5b;box-shadow:0 16px 40px #0b1f4d2e}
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
        .logo{height:48px;width:48px;display:block;border:2px solid #fff;border-radius:14px}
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
        .badge{background:#2f80ed;color:#fff;border-radius:999px;padding:.1rem .6rem;margin-left:.4rem;font-size:.75rem;text-transform:uppercase}
        header .who button{background:transparent;color:#fff;border:1px solid #6aa7ff;border-radius:6px;padding:.3rem .8rem;cursor:pointer}
        main{width:100%;max-width:960px;margin:2rem auto;padding:0 1rem;flex:1 0 auto}
        /* No forced minimum height: a page with little content does not scroll, and the footer rests at the bottom of the
           screen (body is a column at least 100vh tall and .app-body takes the spare room). Longer pages scroll as usual. */
        footer.site{flex:0 0 auto;background:linear-gradient(90deg,#0b1f4d 0%,#12307a 55%,#1F1A5C 100%);color:#fff;border-top:3px solid;border-image:linear-gradient(90deg,#5B4BDB,#2f80ed,#00b4d8) 1;padding:1rem 1.5rem;font-size:.85rem}
        /* One-table list pages have no footer (the marker is inside the page content, so it follows in-place navigation). Other pages:
           js/footer.js hides it when the content fits the screen. */
        body:has(main [data-no-footer]) footer.site{display:none}
        footer.site .f-row{display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap}
        footer.site .f-brand{display:flex;align-items:center;gap:.9rem}
        footer.site .f-brand img{width:48px;height:48px;display:block;border:2px solid #fff;border-radius:14px}
        footer.site .f-name{color:#fff;font-weight:700;font-size:1.05rem}
        footer.site .f-tag{color:#9dc2ff;font-size:.8rem;margin-top:.1rem}
        footer.site .f-copy{font-size:.8rem;color:#b7cdf5}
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
        header .bell-btn{position:relative;display:flex;align-items:center;justify-content:center;width:38px;height:38px;border:1px solid #6aa7ff;border-radius:50%;background:transparent;color:#fff;padding:0;margin:0;text-decoration:none;transition:background .15s,color .15s,border-color .15s,box-shadow .15s}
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
        .bell-toast{position:fixed;right:1.5rem;bottom:1.5rem;max-width:360px;background:#1F1A5C;color:#fff;padding:.8rem 1.1rem;border-radius:10px;box-shadow:0 10px 30px #0004;font-size:.9rem;z-index:70;text-decoration:none;display:block}
        .bell-toast:hover{background:#2a2380}
        .bell-toast.reminder{background:#8a5200;border-left:5px solid #f0a23b}
        .bell-toast small{display:block;opacity:.8;margin-top:.15rem;font-size:.78rem}
        .bell-toast[hidden]{display:none}
        /* Dashboards: hero, stat cards, panels, breakdown bars (admin/dashboard, agent/dashboard) */
        .dash-hero{display:flex;justify-content:space-between;align-items:flex-end;gap:1rem 2rem;flex-wrap:wrap;margin:.2rem 0 1.4rem}
        .dash-eyebrow{font-size:.78rem;font-weight:600;letter-spacing:.09em;text-transform:uppercase;color:#7b8794;min-height:1em}
        .dash-hero h2{margin:.25rem 0 .1rem;font-size:1.75rem;letter-spacing:-.015em;color:#1F1A5C}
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
        .feed-row{display:flex;justify-content:space-between;align-items:center;gap:1rem;padding:.75rem 0;border-bottom:1px solid #f0f0f3;color:inherit;text-decoration:none}
        .feed-row:last-of-type{border-bottom:0}
        a.feed-link:hover{background:#faf9ff}
        .feed-main{min-width:0;overflow-wrap:anywhere}
        /* Left sidebar (partials/sidebar, js/sidebar.js): always visible beside the content, sticks while scrolling */
        .app-body{display:flex;align-items:flex-start;flex:1 0 auto;width:100%}
        .app-body > main{flex:1 1 0;min-width:0}
        /* 72px = header left padding (.75rem) x 2 + logo (48px): the icons sit in the same column as the header logo */
        .side-menu{position:sticky;top:65px;max-height:calc(100vh - 65px);overflow-y:auto;flex:0 0 72px;width:72px;padding:.6rem 0;align-self:flex-start;display:flex;flex-direction:column;align-items:center;gap:.35rem;z-index:40}
        /* The rail never moves while scrolling: the sticky box is only as tall as its buttons (a full-height one gets pushed up
           by the footer at the end of the page), and .app-body paints the full-height strip behind it. */
        .app-body:has(> .side-menu){background:linear-gradient(#e3e9f5,#e3e9f5) 71px 0/1px 100% no-repeat,linear-gradient(#f9fbff,#f9fbff) 0 0/72px 100% no-repeat}
        button.side-link{border:0;background:none;font:inherit;padding-left:0;padding-right:0;cursor:pointer}
        /* The rail is narrow, but its icons are the same size as the module logos in the panel (44px) */
        .side-menu > .side-link,.side-group > summary{width:64px;padding:.35rem 0;gap:.2rem}
        .side-menu > .side-link .side-ico,.side-group > summary .side-ico{width:44px;height:44px;border-radius:14px}
        .side-menu > .side-link .side-ico svg,.side-group > summary .side-ico svg{width:24px;height:24px}
        .side-menu > .side-link .side-label,.side-group > summary .side-label{font-size:.72rem}
        .side-link.side-modules{--c:#0b7285;--bg:#dff4f7}
        /* The panel a rail button opens: it slides out from just below the navbar, beside the rail (native popover) */
        .side-panel{position:fixed;inset:65px 0 auto 72px;width:auto;margin:0;border:0;border-bottom:1px solid #e3e9f5;border-radius:0 0 12px 0;padding:.4rem 1rem;background:#fff;color:inherit;max-height:calc(100vh - 65px);overflow:hidden;box-shadow:0 8px 18px #12307a1f;clip-path:inset(0 0 100% 0);transition:clip-path .28s ease,overlay .28s allow-discrete,display .28s allow-discrete}
        .side-panel:popover-open{display:flex;align-items:center;gap:1rem;clip-path:inset(0 0 -40px 0)}
        @starting-style{.side-panel:popover-open{clip-path:inset(0 0 100% 0)}}
        .side-panel-head{flex:none;color:#1F1A5C;font-size:.82rem}
        /* Tickets: a <details>; its statuses drop down in the rail, right under the button; tiles the SAME size as the module tiles */
        .side-group{display:flex;flex-direction:column;align-items:center}
        .side-group > summary{list-style:none;cursor:pointer;user-select:none}
        .side-group > summary::-webkit-details-marker{display:none}
        .side-group[open] > summary{background:#fff;box-shadow:0 2px 10px #12307a14}
        .side-sub{display:flex;flex-direction:column;align-items:center;gap:.15rem;margin-top:.3rem;padding-top:.35rem;border-top:1px solid #dbe4f5}
        .side-sub .side-link{width:66px;padding:.25rem 0;gap:.15rem}
        .side-sub .side-ico{width:44px;height:44px;border-radius:14px}
        .side-sub .side-ico svg{width:24px;height:24px}
        .side-sub .side-label{font-size:.72rem}
        .side-sub .side-link.active::before{display:none}
        /* Modules: one slim row. With JavaScript the scrollbar is replaced by a small arrow at each end (wheel and swipe work too);
           without it the scrollbar stays. Logo and text sizes match the ticket tiles; only the space around them is smaller. */
        #side-panel-modules{padding-top:2px;padding-bottom:2px}
        #side-panel-modules:popover-open{gap:.5rem}
        .side-scroll{display:none;flex:none;align-items:center;justify-content:center;width:28px;height:44px;padding:0;border:1px solid #e3e9f5;border-radius:8px;background:#f5f8ff;color:#12307a;cursor:pointer}
        .side-scroll:hover{background:#e6ecf8}
        html.side-js .side-scroll{display:flex}
        html.side-js .side-module-grid{scrollbar-width:none}
        html.side-js .side-module-grid::-webkit-scrollbar{display:none}
        @media (pointer:coarse){html.side-js .side-scroll{display:none}}   /* a finger swipes the row */
        .side-module-grid{flex:1;min-width:0;display:flex;flex-wrap:nowrap;gap:.3rem;overflow-x:auto;padding:2px 0 0;scrollbar-width:thin;scrollbar-color:#b9c6e4 #eef2fb}
        .side-module{flex:0 0 88px;display:flex;flex-direction:column;align-items:center;gap:.15rem;padding:.1rem 0;border-radius:12px;font-size:.72rem;font-weight:600;line-height:1.15;color:#3e4c59;text-align:center;overflow-wrap:anywhere;transition:background .15s}
        .side-module:hover{background:#f4f6fd}
        .module-logo{display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:14px;color:#fff;transition:transform .15s}
        .side-module:hover .module-logo{transform:translateY(-2px)}
        /* The "Recent" panel behind the header logo (partials/recent): visited pages as chips in one row */
        #recent-panel{left:0}   /* right under the logo, so the pointer can move straight down into it */
        .recent-row{flex:1;min-width:0;display:flex;align-items:center;gap:.5rem;overflow-x:auto;padding:.35rem 0;scrollbar-width:thin}
        .recent-list{display:flex;gap:.5rem}
        .recent-item{flex:none;max-width:220px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;border:1px solid #e3e9f5;border-radius:999px;padding:.35rem .85rem;font-size:.82rem;font-weight:600;color:#12307a;background:#f5f8ff;text-decoration:none}
        .recent-item:hover{background:#e6ecf8}
        .recent-list .recent-item{display:flex;flex-direction:column;border-radius:9px;padding:.18rem .7rem;line-height:1.25}
        .recent-item span{overflow:hidden;text-overflow:ellipsis}
        .recent-item small{font-size:.66rem;font-weight:500;color:#7b8794}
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
        @media (max-width:860px){.app-body{flex-direction:column}.app-body:has(> .side-menu){background:none}.side-menu{position:sticky;top:65px;max-height:none;align-self:stretch;width:100%;flex:none;flex-direction:row;flex-wrap:wrap;justify-content:center;padding:.7rem 0 .5rem;border-right:0;border-bottom:1px solid #e3e9f5;background:#f5f8ff}.side-link{width:76px}.side-panel{left:0}.side-link.active::before{display:none}}
        /* ---- Phones and tablets. Keep these AFTER the base rules, which they override. ---- */
        .nav-links{display:flex;align-items:center;position:static;inset:auto;width:auto;height:auto;margin:0;padding:0;border:0;background:none;color:inherit;overflow:visible}
        .nav-toggle,.nav-account{display:none}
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
                .nav-links:popover-open{display:flex;flex-direction:column;align-items:stretch;gap:.15rem;position:fixed;inset:65px auto auto 0;width:min(300px,100vw);max-height:calc(100vh - 65px);max-height:calc(100dvh - 65px);overflow-y:auto;padding:.5rem;background:#0b1f4d;border-radius:0 0 12px 0;box-shadow:0 14px 30px #0006}
                .nav-links a{margin:0;padding:.7rem .8rem}
            }
        }
        @media (max-width:860px){
            /* Stacked layout: main is as tall as its content (the row layout's zero flex-basis would let the footer cover it) */
            .app-body{align-items:stretch}
            .app-body > main{flex:1 0 auto}
            main{margin:1rem auto}
            .side-menu{padding:.35rem 0}
            /* Open below the rail row, so its button stays uncovered and a second tap closes the panel */
            .side-menu .side-panel{top:120px;max-height:calc(100dvh - 120px)}
            .side-menu{overflow:visible}
            .side-group{position:relative}
            .side-sub{position:absolute;top:calc(100% + 8px);left:50%;transform:translateX(-50%);align-items:stretch;width:180px;max-height:calc(100dvh - 140px);overflow-y:auto;margin:0;padding:.35rem;background:#fff;border:1px solid #e3e9f5;border-radius:12px;box-shadow:0 14px 30px #12307a2e;z-index:45}
            .side-sub .side-link{flex-direction:row;width:auto;gap:.6rem;padding:.4rem .6rem}
            .side-sub .side-label{font-size:.72rem}
            .side-menu > .side-link,.side-group > summary{width:auto;flex-direction:row;gap:.45rem;padding:.25rem .8rem}
            .side-menu > .side-link .side-ico,.side-group > summary .side-ico{width:34px;height:34px;border-radius:10px}
            .side-menu > .side-link .side-label,.side-group > summary .side-label{font-size:.82rem}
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
            .dash-hero h2{font-size:1.4rem}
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
            .bell-toast{left:.75rem;right:.75rem;bottom:.75rem;max-width:none}
            dialog.modal,dialog.modal.wide{width:calc(100vw - 1rem);max-width:calc(100vw - 1rem);max-height:calc(100dvh - 1rem);padding:1rem}
            .hist-top{flex-wrap:wrap;gap:.2rem 1rem}
            .panel-head{flex-wrap:wrap}
            .legend{white-space:normal}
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
            {{-- On narrow screens these links fold into a menu (native popover, so it needs no JavaScript). --}}
            <button type="button" class="nav-toggle" popovertarget="nav-links" aria-label="Menu" title="Menu">
                <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="M4 6h16"/><path d="M4 12h16"/><path d="M4 18h16"/></svg>
            </button>
            <div id="nav-links" class="nav-links" popover data-sync>
            <a @if(request()->routeIs('admin.dashboard', 'agent.dashboard')) class="active" aria-current="true" @endif href="{{ route(auth()->user()->homeRoute()) }}">Dashboard</a>
            <a @if(request()->routeIs('companies.*')) class="active" aria-current="true" @endif href="{{ route('companies.index') }}">Companies</a>
            <a @if(request()->routeIs('contacts.*')) class="active" aria-current="true" @endif href="{{ route('contacts.index') }}">Contacts</a>
            <a @if(request()->routeIs('interactions.*')) class="active" aria-current="true" @endif href="{{ route('interactions.index') }}">Conversations</a>
            @if(auth()->user()->isAdmin())
                <a @if(request()->routeIs('admin.users.*')) class="active" aria-current="true" @endif href="{{ route('admin.users.index') }}">Users</a>
            @endif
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
            @if(auth()->user()->isAdmin())
                {{-- Team progress: the admin's daily check of every agent (icon beside the calendar). --}}
                <a class="bell-btn cal-btn {{ request()->routeIs('admin.progress') ? 'active' : '' }}" href="{{ route('admin.progress') }}" title="Team progress" aria-label="Team progress">
                    <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M7 15l4-4 3 3 5-6"/><path d="M16 8h3v3"/></svg>
                </a>
            @endif
            <a class="bell-btn cal-btn {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}" title="Calendar" aria-label="Calendar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/></svg>
            </a>
            @include('partials.notification-bell')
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
    @include('partials.recent')
@endauth
{{-- Signed-in pages: the left sidebar and the content side by side. <main> stays the element partial.js swaps. --}}
<div class="app-body">
@auth
    @include('partials.sidebar')
@endauth
<main>@auth @include('partials.breadcrumbs') @endauth @yield('content')</main>
</div>
<footer class="site">
    <div class="f-row">
        <div class="f-brand">
            <img src="{{ asset('images/crc-badge.svg') }}" alt="cRc">
            <div>
                <div class="f-name">Customer Relationship Console</div>
                <div class="f-tag">Every client, ticket and conversation in one place.</div>
            </div>
        </div>
        <span class="f-copy">&copy; {{ date('Y') }} Client Support Desk. All rights reserved.</span>
    </div>
</footer>
<script src="{{ asset('js/partial.js') }}" defer></script>
<script src="{{ asset('js/footer.js') }}" defer></script>
@auth
    <script src="{{ asset('js/notifications.js') }}" defer></script>
    <script src="{{ asset('js/sidebar.js') }}" defer></script>
    <script src="{{ asset('js/recent.js') }}" defer></script>
    <script src="{{ asset('js/pins.js') }}" defer></script>
    {{-- "My profile" over the current page: filled from /account. --}}
    <script id="me-js" src="{{ asset('js/profile.js') }}" data-url="{{ route('account.show') }}" defer></script>
@endauth
</body>
</html>
