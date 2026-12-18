{{-- CRM pills and small layout pieces, shared by every CRM page (pushed once per page). --}}
@once
@push('assets')
<style>
    .pill.lead-new,.pill.deal-qualified,.pill.camp-planned,.pill.mem-added{background:#dbe8ff;color:#1d4e9e}
    .pill.lead-contacted,.pill.deal-proposal,.pill.mem-contacted,.pill.act-open{background:#fff1d6;color:#8a5a00}
    .pill.deal-negotiation,.pill.camp-active{background:#e8e4ff;color:#3c30a8}
    .pill.lead-qualified,.pill.deal-won,.pill.camp-completed,.pill.mem-responded,.pill.act-done{background:#cdeede;color:#0b5b3a}
    .pill.lead-lost,.pill.deal-lost,.pill.act-overdue{background:#fbd6d6;color:#a11a1a}
    .pill.lead-converted{background:#d7f0f7;color:#0b5468}
    .pill.camp-cancelled,.pill.act-cancelled{background:#eef0f3;color:#7b8794}
    .crm-head{display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:.6rem}
    .crm-head h2{margin:0}
    .crm-actions{display:flex;gap:.5rem;flex-wrap:wrap}
    .crm-actions form{display:inline}
    .crm-stats{display:grid;grid-template-columns:repeat(auto-fit,minmax(140px,1fr));gap:.6rem;margin:.8rem 0}
    .crm-stat{border:1px solid #e8eaf0;border-radius:10px;padding:.6rem .8rem;background:#fff;min-width:0}
    .crm-stat b{display:block;font-size:1.15rem;overflow-wrap:anywhere}
    .crm-stat span{font-size:.78rem;color:#7b8794}
    .board{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.8rem}
    .board-col{background:#f8f9fb;border:1px solid #e8eaf0;border-radius:10px;padding:.6rem;min-width:0}
    .board-col h3{margin:.1rem 0 .5rem;font-size:.95rem;display:flex;justify-content:space-between;gap:.4rem}
    .board-card{background:#fff;border:1px solid #e8eaf0;border-radius:8px;padding:.55rem .6rem;margin-bottom:.5rem}
    .board-card a{font-weight:600;overflow-wrap:anywhere}
    .board-card .muted{font-size:.8rem;overflow-wrap:anywhere}
    .board-card form{display:inline}
    .board-card .btn{padding:.2rem .5rem;font-size:.75rem;margin-top:.35rem}
    @media (max-width:800px){.board{grid-template-columns:minmax(0,1fr)}}

    /* Status cards (lead and task pages): a coloured edge and number per status; the current filter is outlined. */

    /* Detail sheet: top bar (trail + actions), hero (initials, name, key facts), tabs, two-column overview. */
    .crm-sheet{background:#fff;border:1px solid #e6e8ee;border-radius:14px;overflow:hidden;margin-bottom:1rem}
    .crm-sheet-top{display:flex;justify-content:space-between;align-items:center;gap:.6rem;flex-wrap:wrap;padding:.7rem 1.1rem;border-bottom:1px solid #eef0f4}
    .crm-trail{font-size:.88rem;color:#52606d}.crm-trail a{font-weight:600}.crm-trail i{font-style:normal;margin:0 .4rem;color:#aab2bd}
    .crm-hero{display:flex;gap:1rem;align-items:center;padding:1.1rem 1.1rem .6rem;min-width:0}
    .crm-ava{flex:none;width:58px;height:58px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:1.15rem;letter-spacing:.02em;background:var(--t,#3e4c59)}
    .crm-hero h2{margin:0;font-size:1.25rem;display:flex;align-items:center;gap:.4rem;flex-wrap:wrap;overflow-wrap:anywhere}
    .crm-hero .crm-sub{margin-top:.25rem;display:flex;gap:.35rem;flex-wrap:wrap;align-items:center;font-size:.85rem}
    .crm-keys{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.55rem 1.4rem;padding:.4rem 1.1rem 1rem;border-bottom:1px solid #eef0f4}
    .crm-key{display:grid;grid-template-columns:7.5rem minmax(0,1fr);gap:.6rem;font-size:.9rem;align-items:baseline}
    .crm-key>span:first-child,.crm-kv dt{color:#7b8794}
    .crm-key>span:last-child{overflow-wrap:anywhere}
    .crm-tabs>input{position:absolute;opacity:0;pointer-events:none}
    .crm-tablist{display:flex;gap:1.4rem;padding:0 1.1rem;border-bottom:1px solid #eef0f4;overflow-x:auto}
    .crm-tablist label{padding:.75rem 0 .6rem;cursor:pointer;color:#52606d;font-weight:500;border-bottom:2px solid transparent;white-space:nowrap}
    .crm-panel{display:none;padding:1rem 1.1rem 1.2rem}
    .crm-tabs>input:nth-of-type(1):checked~.crm-tablist label:nth-of-type(1),.crm-tabs>input:nth-of-type(2):checked~.crm-tablist label:nth-of-type(2),.crm-tabs>input:nth-of-type(3):checked~.crm-tablist label:nth-of-type(3),.crm-tabs>input:nth-of-type(4):checked~.crm-tablist label:nth-of-type(4){color:var(--brand,#5B4BDB);border-bottom-color:var(--brand,#5B4BDB);font-weight:600}
    .crm-tabs>input:nth-of-type(1):checked~.crm-panel:nth-of-type(1),.crm-tabs>input:nth-of-type(2):checked~.crm-panel:nth-of-type(2),.crm-tabs>input:nth-of-type(3):checked~.crm-panel:nth-of-type(3),.crm-tabs>input:nth-of-type(4):checked~.crm-panel:nth-of-type(4){display:block}
    .crm-tabs>input:focus-visible~.crm-tablist{outline:2px solid var(--brand,#5B4BDB);outline-offset:-2px}
    .crm-kv{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.2rem 2rem;margin:0}
    .crm-kv>div{display:grid;grid-template-columns:9.5rem minmax(0,1fr);gap:.8rem;padding:.45rem 0;font-size:.92rem}
    .crm-kv dd{margin:0;overflow-wrap:anywhere}
    .crm-kv .wide{grid-column:1/-1}
    .crm-section{margin:1rem 0 .3rem;font-size:.95rem;padding-top:.8rem;border-top:1px solid #eef0f4}
    .crm-note{font-size:1.05rem;white-space:pre-wrap}
    .crm-note-meta{font-size:.8rem;color:#7b8794;margin-top:.2rem}
    .crm-note-meta a{margin-right:.5rem}
    @media (max-width:900px){.crm-keys{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media (max-width:700px){.crm-keys,.crm-kv{grid-template-columns:minmax(0,1fr)}.crm-kv>div,.crm-key{grid-template-columns:7rem minmax(0,1fr)}.crm-hero{padding:.9rem .9rem .5rem}.crm-ava{width:46px;height:46px;font-size:1rem}.crm-panel,.crm-keys,.crm-sheet-top{padding-left:.9rem;padding-right:.9rem}}
</style>
@endpush
@endonce
