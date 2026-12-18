{{-- Month grid and agenda styles, shared by the support calendar and the CRM calendar. --}}
<style>
    .cal-nav{display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap;margin-bottom:.9rem}
    .cal-nav h3{margin:0;font-size:1.25rem;letter-spacing:-.01em;color:var(--ink)}
    .cal-nav-btns{display:flex;gap:.4rem}
    .cal-nav-btns .btn{padding:.4rem .8rem;line-height:1.2}
    .cal-legend{display:flex;gap:1rem;flex-wrap:wrap;font-size:.78rem;color:#7b8794;margin-bottom:.8rem}
    .cal-legend i{display:inline-block;width:.7rem;height:.7rem;border-radius:3px;margin-right:.3rem;vertical-align:-1px}
    .cal-grid{display:grid;grid-template-columns:repeat(7,minmax(0,1fr));border-top:1px solid #e8eaf0;border-left:1px solid #e8eaf0;border-radius:10px;overflow:hidden}
    .cal-dow{padding:.5rem .6rem;font-size:.74rem;font-weight:600;letter-spacing:.06em;text-transform:uppercase;color:#7b8794;background:#f8f9fb;border-right:1px solid #e8eaf0;border-bottom:1px solid #e8eaf0}
    .cal-day{display:flex;flex-direction:column;gap:3px;min-height:112px;padding:.4rem .45rem;border-right:1px solid #e8eaf0;border-bottom:1px solid #e8eaf0;color:inherit;text-decoration:none;background:#fff;min-width:0;transition:background .1s}
    .cal-day:hover{background:#faf9ff}
    .cal-day.out{background:#fafbfc;color:#aab2bd}
    .cal-day.selected{box-shadow:inset 0 0 0 2px var(--brand);background:#f6f5ff}
    .cal-num{align-self:flex-start;min-width:24px;height:24px;padding:0 5px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:.82rem;font-weight:600}
    .cal-day.today .cal-num{background:var(--brand);color:#fff}
    .cal-chip{display:block;font-size:.72rem;line-height:1.35;padding:1px 6px;border-radius:5px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
    .cal-chip.overdue{background:#fde8e8;color:#a11a1a;font-weight:600}
    .cal-chip.due{background:#fff1d6;color:#8a5200}
    .cal-chip.plan{background:#e8e4ff;color:#3c30a8}
    .cal-chip.plan.mod-support{background:#dbe8ff;color:#1d4e9e}
    .cal-chip.plan.mod-crm{background:#fde4ee;color:#a61e4d}
    .cal-chip.done{background:#eef0f3;color:#7b8794;text-decoration:line-through}
    .cal-more{font-size:.7rem;color:#7b8794;padding-left:4px}
    .ag-item{display:grid;grid-template-columns:4.6rem minmax(0,1fr) auto;gap:.2rem .8rem;align-items:start;padding:.8rem 0;border-bottom:1px solid #f0f0f3}
    .ag-item:last-of-type{border-bottom:0}
    .ag-time{font-size:.82rem;font-weight:600;color:#3e4c59;padding-top:2px}
    .ag-title{font-weight:600;overflow-wrap:anywhere}
    .ag-title.done{text-decoration:line-through;color:#7b8794}
    .ag-meta{font-size:.8rem;color:#7b8794;margin-top:.15rem;overflow-wrap:anywhere}
    .ag-acts{display:flex;gap:.3rem;flex-wrap:wrap;justify-content:flex-end}
    .ag-acts form{display:inline}
    .ag-acts .btn,.ag-acts button{padding:.25rem .6rem;font-size:.78rem}
    .kind{display:inline-block;font-size:.68rem;font-weight:700;letter-spacing:.04em;text-transform:uppercase;border-radius:999px;padding:.05rem .5rem;margin-right:.35rem}
    .kind.plan.mod-support{background:#dbe8ff;color:#1d4e9e}.kind.plan.mod-crm{background:#fde4ee;color:#a61e4d}
    .kind.plan{background:#e8e4ff;color:#3c30a8}.kind.overdue{background:#fde8e8;color:#a11a1a}.kind.due{background:#fff1d6;color:#8a5200}
    .od-row{display:flex;justify-content:space-between;gap:1rem;align-items:center;padding:.65rem 0;border-bottom:1px solid #f0f0f3;text-decoration:none;color:inherit}
    .od-row:last-of-type{border-bottom:0}
    .od-row:hover{background:#fff8f8}
    @media (max-width:700px){.cal-day{min-height:70px}.cal-chip{font-size:.62rem}.ag-item{grid-template-columns:3.6rem minmax(0,1fr)}.ag-acts{grid-column:2;justify-content:flex-start}}
    /* Phones: a day cell is too narrow for titles, so each entry is a coloured bar; tap the day to read them below */
    @media (max-width:640px){.cal-day{padding:.3rem .2rem}.cal-dow{padding:.4rem 0;text-align:center;letter-spacing:0;font-size:.68rem}.cal-num{align-self:center}.cal-chip{font-size:0;height:6px;padding:0}.cal-chip.overdue{background:#d94b4b}.cal-chip.due{background:#f0a23b}.cal-chip.plan{background:#5B4BDB}.cal-chip.done{background:#cbd2d9}.cal-more{font-size:.62rem;padding:0;text-align:center}}
</style>
