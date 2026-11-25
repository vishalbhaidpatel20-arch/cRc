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
        header{background:linear-gradient(90deg,#0b1f4d 0%,#12307a 55%,#1F1A5C 100%);color:#1F1A5C;padding:0 1.5rem;height:65px;display:flex;justify-content:space-between;align-items:center;border-bottom:3px solid;border-image:linear-gradient(90deg,#00b4d8,#2f80ed,#5B4BDB) 1}
        header .who{font-size:.9rem;color:#fff}
        .logo{height:48px;width:48px;display:block;border:2px solid #fff;border-radius:14px}
        nav a.brand{display:flex;align-items:center;margin-right:1.5rem}
        nav a.brand:hover{text-decoration:none}
        nav{display:flex;align-items:center}
        .badge{background:#2f80ed;color:#fff;border-radius:999px;padding:.1rem .6rem;margin-left:.4rem;font-size:.75rem;text-transform:uppercase}
        header .who button{background:transparent;color:#fff;border:1px solid #6aa7ff;border-radius:6px;padding:.3rem .8rem;cursor:pointer}
        main{width:100%;max-width:960px;margin:2rem auto;padding:0 1rem;flex:1 0 auto}
        /* Signed-in pages: the content fills the first screen, so the footer starts below the fold and shows only when you scroll */
        body:has(header) main{min-height:calc(100vh - 65px - 4rem)}
        footer.site{flex:0 0 auto;background:linear-gradient(90deg,#0b1f4d 0%,#12307a 55%,#1F1A5C 100%);color:#fff;border-top:3px solid;border-image:linear-gradient(90deg,#5B4BDB,#2f80ed,#00b4d8) 1;padding:1.2rem 1.5rem 1rem;font-size:.85rem}
        footer.site .f-row{display:flex;align-items:center;justify-content:space-between;gap:1.5rem;flex-wrap:wrap}
        footer.site .f-brand{display:flex;align-items:center;gap:.9rem}
        footer.site .f-brand img{width:48px;height:48px;display:block;border:2px solid #fff;border-radius:14px}
        footer.site .f-name{color:#fff;font-weight:700;font-size:1.05rem}
        footer.site .f-tag{color:#9dc2ff;font-size:.8rem;margin-top:.1rem}
        footer.site .f-copy{margin-top:.9rem;padding-top:.8rem;border-top:1px solid #ffffff26;display:flex;justify-content:space-between;gap:1rem;flex-wrap:wrap;font-size:.8rem;color:#b7cdf5}
        footer.site .f-copy .who-role{color:#fff;background:#2f80ed;border-radius:999px;padding:.1rem .6rem;font-size:.75rem;text-transform:uppercase}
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
        .filters input[name=q]{width:250px}
        .btn{display:inline-block;padding:.5rem 1rem;background:#1F1A5C;color:#fff;border:0;border-radius:6px;cursor:pointer;text-decoration:none;font-size:.9rem}
        .btn.light{background:#e4e7eb;color:#1f2933}
        .tag{font-size:.75rem;background:#e4e7eb;border-radius:999px;padding:.1rem .5rem}
        .tag.off{background:#fde8e8;color:#b42318}
        .tag.critical{background:#fde8e8;color:#b42318}
        .tag.high{background:#fff0d6;color:#9a5b00}
        .tag.medium{background:#e7f0ff;color:#1d4e9e}
        .tag.low{background:#e4e7eb;color:#52606d}
        .overdue{color:#b42318;font-weight:600}

        /* Contact page / conversation log */
        .contact-grid{display:grid;grid-template-columns:300px minmax(0,1fr);gap:1.5rem;align-items:start}
        @media (max-width:800px){.contact-grid{grid-template-columns:1fr}}
        .contact-grid{grid-template-columns:360px minmax(0,1fr)}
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
        .log-two{display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:.2rem 1rem;margin-top:.2rem}
        .log-two label{margin-top:.5rem}
        .row3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.6rem}
        @media (max-width:560px){.row3{grid-template-columns:1fr}}
        .log-foot{display:flex;justify-content:space-between;align-items:center;gap:.8rem;margin-top:.7rem;flex-wrap:wrap}
        .log-foot .fu{display:flex;align-items:center;gap:.5rem;background:none;padding:0;font-size:.9rem;color:#52606d}
        .log-foot input[type=date]{width:auto}
        .hist-head{display:flex;justify-content:space-between;align-items:center;margin-top:1.6rem}
        .hist-head h3{margin:0;font-size:1.05rem;color:#1f2933}
        .hist-head .muted{background:#f1f3f9;border-radius:999px;padding:.1rem .75rem;font-size:.8rem}
        .hist-item{display:flex;gap:.9rem;padding:.9rem 1.05rem;margin-top:.7rem;background:#fff;border:1px solid #e8eaf0;border-left:3px solid #5B4BDB;border-radius:12px;box-shadow:0 1px 2px #1f1a5c0f;line-height:1.5;transition:box-shadow .12s}
        .hist-item:hover{box-shadow:0 6px 16px #1f1a5c1a}
        .hist-icon{flex:0 0 38px;width:38px;height:38px;border-radius:12px;background:#ece9ff;display:flex;align-items:center;justify-content:center;color:#4a3fb0}
        .hist-top{display:flex;justify-content:space-between;gap:1rem;margin-bottom:.15rem}
        .hist-top strong{color:#1f2933;text-transform:capitalize}
        /* Pop-up dialogs */
        dialog.modal{border:0;border-radius:14px;padding:1.3rem 1.4rem;width:min(520px,92vw);max-height:92vh;overflow-y:auto;box-shadow:0 20px 60px #0004;color:inherit}
        dialog.modal.wide{width:min(640px,94vw)}
        dialog.modal::backdrop{background:#1f1a5c66}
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
        /* 96px = header padding (1.5rem) x 2 + logo (48px): the icons sit in the same column as the header logo */
        .side-menu{position:sticky;top:0;flex:0 0 96px;width:96px;background:linear-gradient(180deg,#f5f8ff,#fff 60%);border-right:1px solid #e3e9f5;padding:1rem 0;align-self:stretch;display:flex;flex-direction:column;align-items:center;gap:.55rem;z-index:40}
        .side-head{font-size:.66rem;font-weight:700;letter-spacing:.12em;text-transform:uppercase;color:#5b6b86;margin-bottom:.15rem}
        /* One tile per status, in that status's colour (same as the table pills): soft tile + coloured icon, a count badge,
           a label under it. Hover lifts it; the active one is filled with a white icon and a bar on the left. */
        .side-link{--c:#12307a;--bg:#e6ecf8;position:relative;display:flex;flex-direction:column;align-items:center;gap:.28rem;width:88px;padding:.45rem 0 .5rem;border-radius:12px;text-decoration:none;transition:background .15s}
        .side-link.st-open{--c:#1d6fc4;--bg:#e1efff}
        .side-link.st-in_progress{--c:#5B4BDB;--bg:#ece9ff}
        .side-link.st-waiting{--c:#b26b00;--bg:#fff1d6}
        .side-link.st-resolved{--c:#0b7a4b;--bg:#e1f5ea}
        .side-ico{position:relative;display:flex;align-items:center;justify-content:center;width:44px;height:44px;border-radius:14px;color:var(--c);background:var(--bg);transition:transform .15s,box-shadow .15s,background .15s,color .15s}
        .side-label{font-size:.72rem;font-weight:600;line-height:1.15;text-align:center;color:#3e4c59}
        .side-link:hover{background:#ffffffb3}
        .side-link:hover .side-ico,.side-link:focus-visible .side-ico{transform:translateY(-2px);box-shadow:0 6px 14px #12307a26}
        .side-link:focus-visible{outline:2px solid var(--c);outline-offset:1px}
        .side-link.active{background:#fff;box-shadow:0 2px 10px #12307a14}
        .side-link.active::before{content:"";position:absolute;left:-4px;top:12px;bottom:12px;width:4px;border-radius:0 4px 4px 0;background:var(--c)}
        .side-link.active .side-ico{background:var(--c);color:#fff;box-shadow:0 6px 14px #12307a33}
        .side-link.active .side-label{color:var(--c);font-weight:700}
        @media (max-width:860px){.app-body{flex-direction:column}.side-menu{position:static;width:100%;flex:none;flex-direction:row;flex-wrap:wrap;justify-content:center;padding:.7rem 0 .5rem;border-right:0;border-bottom:1px solid #e3e9f5;background:#f5f8ff}.side-head{display:none}.side-link{width:76px}.side-link.active::before{display:none}}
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
                <img class="logo" src="{{ asset('images/crc-badge.svg') }}" alt="cRc, Customer Relationship Console" title="cRc, Customer Relationship Console">
            </a>
            <a href="{{ route(auth()->user()->homeRoute()) }}">Dashboard</a>
            <a href="{{ route('companies.index') }}">Companies</a>
            <a href="{{ route('contacts.index') }}">Contacts</a>
            <a href="{{ route('interactions.index') }}">Conversations</a>
            <a href="{{ route('follow-ups.index') }}">Follow-ups</a>
            @if(auth()->user()->isAdmin())
                <a href="{{ route('admin.progress') }}">Team progress</a>
                <a href="{{ route('admin.users.index') }}">Users</a>
            @endif
        </nav>
        <div class="hright">
            {{-- The calendar lives beside the bell as an icon (not in the text menu). --}}
            <a class="bell-btn cal-btn {{ request()->routeIs('calendar.*') ? 'active' : '' }}" href="{{ route('calendar.index') }}" title="Calendar" aria-label="Calendar">
                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h18"/><path d="M8 14h.01"/><path d="M12 14h.01"/><path d="M16 14h.01"/><path d="M8 18h.01"/><path d="M12 18h.01"/></svg>
            </a>
            @include('partials.notification-bell')
            <form method="POST" action="{{ route('logout') }}" class="who" data-no-ajax>
                @csrf
                @if(auth()->user()->isAgent())<a href="{{ route('account.show') }}" title="My account" style="color:inherit;text-decoration:none">{{ auth()->user()->full_name }}</a>@else{{ auth()->user()->full_name }}@endif<span class="badge">{{ auth()->user()->role }}</span>
                <button type="submit">Log out</button>
            </form>
        </div>
    </header>
@endauth
{{-- Signed-in pages: the left sidebar and the content side by side. <main> stays the element partial.js swaps. --}}
<div class="app-body">
@auth
    @include('partials.sidebar')
@endauth
<main>@yield('content')</main>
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
    </div>
    <div class="f-copy">
        <span>&copy; {{ date('Y') }} Client Support Desk. All rights reserved.</span>
        @auth
            <span>Signed in as <strong class="who-role">{{ ucfirst(auth()->user()->role) }}</strong> &middot; {{ \Illuminate\Support\Str::of(auth()->user()->full_name)->before(' ') }}</span>
        @endauth
    </div>
</footer>
<script src="{{ asset('js/partial.js') }}" defer></script>
@auth
    <script src="{{ asset('js/notifications.js') }}" defer></script>
    <script src="{{ asset('js/sidebar.js') }}" defer></script>
@endauth
</body>
</html>
