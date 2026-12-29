<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="dash-hero" data-banner="crm">
        <div>
            <div class="dash-eyebrow">CRM Desk</div>
            <h2>{{ model.before }}'s dashboard <span class="crm-badge" title="The CRM Desk is not built yet: these numbers are examples"><i></i>Sample data &middot; coming soon</span></h2>
            <p class="dash-sub">Welcome, {{ model.full_name }}. Leads, deals and the day's sales work at a glance.</p>
        </div>
    </div>

    <div class="crm-kpis">
        <template v-for="(item1, index1) in model.kpisRows" :key="index1">
            <div class="kpi" :style="'--k:' + (item1.tone ?? '')">
                <div class="kpi-top">
                    <span class="kpi-ic"><svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item1.icon"></svg></span>
                    <div class="kpi-main"><div class="kpi-n">{{ item1.value }}</div><div class="kpi-l">{{ item1.label }}</div></div>
                    <span :class="item1.classes" title="Compared with last month">{{ item1.trend }} {{ item1.trend2 }}%</span>
                </div>
                <div class="kpi-h">{{ item1.hint }}</div>
                <svg class="spark" viewBox="0 0 100 32" preserveAspectRatio="none" aria-hidden="true">
                    <path :d="(item1.spark ?? '') + ' L100 32 L0 32 Z'" :fill="item1.tone2" opacity=".09"/>
                    <path :d="item1.spark2" fill="none" :stroke="item1.tone3" stroke-width="2" vector-effect="non-scaling-stroke" stroke-linejoin="round" stroke-linecap="round"/>
                </svg>
            </div>
        </template>
    </div>

    <div class="crm-grid">
        <div class="panel">
            <div class="panel-head"><div><h3 class="panel-title">Sales pipeline</h3><div class="panel-sub">From lead to won, with the value at each stage</div></div></div>
            <div class="funnel">
                <template v-for="(item1, index1) in model.funnelRows" :key="index1">
                    <div class="f-row">
                        <span>{{ item1.label2 }}</span>
                        <div class="f-track"><div class="f-bar" :style="'--f:' + (item1.color ?? '') + ';width:' + (item1.funnelMax ?? '') + '%'">{{ item1.count }}</div></div>
                        <em>{{ item1.amount }}</em>
                    </div>
                </template>
            </div>
            <p class="f-conv">{{ model.funnelMax }}% of leads become won deals.</p>
        </div>
        <div class="panel">
            <div class="panel-head"><div><h3 class="panel-title">Leads by source</h3><div class="panel-sub">Where the leads come from</div></div></div>
            <div class="donut-wrap">
                <div class="donut" :style="'--ring:' + (model.ring ?? '')"><div><strong>{{ model.value }}</strong><span>leads</span></div></div>
                <ul class="legend-list">
                    <template v-for="(item1, index1) in model.sourcesRows" :key="index1">
                        <li :style="'--c:' + (item1.color2 ?? '')"><i></i>{{ item1.label3 }}<b>{{ item1.srcTotal }}%</b></li>
                    </template>
                </ul>
            </div>
        </div>
    </div>

    <div class="crm-grid">
        <div class="crm-col">
            <div class="panel">
                <div class="panel-head"><div><h3 class="panel-title">Leads</h3><div class="panel-sub">The latest ones, with their score</div></div></div>
                <div style="overflow-x:auto">
                    <table class="lead-table">
                        <thead><tr><th>Lead</th><th class="hide-s">Source</th><th>Status</th><th>Score</th><th class="hide-s">Added</th></tr></thead>
                        <tbody>
                            <template v-for="(item1, index1) in model.leadsRows" :key="index1">

                                <tr>
                                    <td><span class="who"><span class="av" :style="'--a1:' + (item1.pal ?? '') + ';--a2:' + (item1.pal2 ?? '')">{{ item1.name }}</span><span><b>{{ item1.name2 }}</b><small>{{ item1.company }}</small></span></span></td>
                                    <td class="hide-s">{{ item1.source }}</td>
                                    <td><span :class="'pill-s ' + (item1.status ?? '')">{{ item1.status2 }}</span></td>
                                    <td><span class="score"><i><em :style="'width:' + (item1.score ?? '') + '%;background:' + (item1.score2 ?? '')"></em></i><b>{{ item1.score3 }}</b></span></td>
                                    <td class="hide-s" style="color:#7b8794;white-space:nowrap">{{ item1.added }}</td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="panel">
                <div class="panel-head"><div><h3 class="panel-title">Deals</h3><div class="panel-sub">Biggest open deals and their chance to close</div></div></div>
                <template v-for="(item1, index1) in model.dealsRows" :key="index1">
                    <div class="deal">
                        <div class="deal-top"><b>{{ item1.name3 }}</b><strong>{{ item1.amount2 }}</strong></div>
                        <small>{{ item1.company2 }} &middot; {{ item1.stage }} &middot; closes {{ item1.close }}</small>
                        <div class="chance"><i><em :style="'width:' + (item1.chance ?? '') + '%'"></em></i>{{ item1.chance2 }}%</div>
                    </div>
                </template>
            </div>
        </div>
        <div class="crm-col">
            <div class="panel">
                <div class="panel-head"><div><h3 class="panel-title">Today's agenda</h3><div class="panel-sub">Meetings, calls and tasks</div></div></div>
                <div class="act-row">
                    <div><strong>{{ model.meetings }}</strong><span>Meetings</span></div>
                    <div><strong>{{ model.calls }}</strong><span>Calls</span></div>
                    <div><strong>{{ model.tasks }}</strong><span>Tasks</span></div>
                </div>
                <ul class="timeline">
                    <template v-for="(item1, index1) in model.agendaRows" :key="index1">
                        <li :style="'--c:' + (item1.color3 ?? '')"><time>{{ item1.time }}</time><div><span class="t-k">{{ item1.kind }}</span><b>{{ item1.title }}</b><small>{{ item1.note }}</small></div></li>
                    </template>
                </ul>
            </div>
            <div class="panel">
                <div class="panel-head"><div><h3 class="panel-title">Campaigns</h3><div class="panel-sub">Opened and replied</div></div></div>
                <template v-for="(item1, index1) in model.campaignsRows" :key="index1">

                    <div class="camp">
                        <span class="ring" :style="'--c:' + (item1.color4 ?? '') + ';--p:' + (item1.open ?? '')" :title="(item1.open2 ?? '') + '% opened'"><span>{{ item1.open3 }}%</span></span>
                        <div><b>{{ item1.name4 }}</b><small>{{ item1.channel }} &middot; {{ item1.sent }} sent &middot; {{ item1.replies }} replies ({{ item1.sent2 }}%)</small></div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</template>

<style>

    .crm-badge{display:inline-flex;align-items:center;gap:.4rem;margin-left:.5rem;vertical-align:middle;padding:.2rem .6rem;letter-spacing:0;border-radius:999px;background:#fff1d6;border:1px solid #f5dfa8;color:#9a5b00;font-size:.78rem;font-weight:700}
    .crm-badge i{width:8px;height:8px;border-radius:50%;background:#f0a23b}
    .crm-kpis{display:grid;grid-template-columns:repeat(auto-fit,minmax(min(220px,100%),1fr));gap:.75rem}
    .kpi{position:relative;overflow:hidden;background:#fff;border:1px solid #eceef5;border-radius:14px;padding:.7rem .9rem .5rem;box-shadow:0 1px 3px #1f1a5c0d,0 10px 24px -16px #1f1a5c33;transition:transform .15s,box-shadow .15s}
    .kpi:hover{transform:translateY(-2px);box-shadow:0 14px 30px -16px #1f1a5c55}
    .kpi::before{content:"";position:absolute;inset:0 0 auto 0;height:3px;background:var(--k)}
    .kpi-top{display:flex;align-items:center;gap:.65rem}
    .kpi-top .kpi-trend{margin-left:auto;align-self:flex-start}
    .kpi-main{min-width:0}
    .kpi-ic{flex:none;width:36px;height:36px;border-radius:10px;display:grid;place-items:center;color:var(--k);background:color-mix(in srgb,var(--k) 12%,#fff)}
    .kpi-trend{padding:.15rem .5rem;border-radius:999px;font-size:.75rem;font-weight:700;background:#e1f5ea;color:#0b7a4b}
    .kpi-trend.down{background:#fde8e8;color:#c92a2a}
    .kpi-n{font-size:1.35rem;font-weight:800;color:#1F1A5C;letter-spacing:-.02em;line-height:1.1}
    .kpi-l{font-size:.8rem;font-weight:600;color:#3e4c59}
    .kpi-h{font-size:.76rem;color:#7b8794}
    .kpi svg.spark{display:block;width:100%;height:22px;margin-top:.35rem}
    .crm-grid{display:grid;grid-template-columns:minmax(0,2fr) minmax(0,1fr);gap:.75rem;margin-top:.75rem;align-items:start}
    .crm-grid .panel{padding:.9rem 1.05rem}
    .crm-grid.even{grid-template-columns:repeat(2,minmax(0,1fr))}
    .crm-col{display:flex;flex-direction:column;gap:.75rem;min-width:0}
    .funnel{display:flex;flex-direction:column;gap:.3rem;margin-top:.6rem}
    .f-row{display:grid;grid-template-columns:6.5rem minmax(0,1fr) 5.5rem;align-items:center;gap:.8rem}
    .f-row > span{font-size:.86rem;font-weight:600;color:#3e4c59}
    .f-track{display:flex;justify-content:center}
    .f-bar{height:24px;min-width:40px;border-radius:7px;font-size:.8rem;display:flex;align-items:center;justify-content:center;color:#fff;font-weight:700;font-size:.9rem;background:var(--f);box-shadow:0 6px 14px -8px var(--f);transition:filter .15s}
    .f-row:hover .f-bar{filter:brightness(1.08)}
    .f-row > em{font-style:normal;text-align:right;font-size:.84rem;font-weight:700;color:#1F1A5C}
    .f-conv{font-size:.78rem;color:#7b8794;margin:.5rem 0 0}
    .donut-wrap{display:flex;align-items:center;gap:1rem;margin-top:.6rem;flex-wrap:wrap}
    .donut{position:relative;flex:0 0 104px;height:104px;border-radius:50%;background:conic-gradient(var(--ring));display:grid;place-items:center}
    .donut::after{content:"";position:absolute;inset:13px;border-radius:50%;background:#fff}
    .donut div{position:relative;z-index:1;text-align:center;line-height:1.1}
    .donut strong{display:block;font-size:1.25rem;color:#1F1A5C}
    .donut span{font-size:.72rem;color:#7b8794;font-weight:600;text-transform:uppercase;letter-spacing:.05em}
    .legend-list{flex:1;min-width:140px;margin:0;padding:0;list-style:none;display:flex;flex-direction:column;gap:.3rem}
    .legend-list li{display:flex;align-items:center;gap:.5rem;font-size:.86rem;color:#3e4c59}
    .legend-list i{width:10px;height:10px;border-radius:3px;background:var(--c)}
    .legend-list b{margin-left:auto;color:#1F1A5C}
    .lead-table{width:100%;border-collapse:collapse;margin-top:.6rem;font-size:.88rem}
    .lead-table th{text-align:left;font-size:.72rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:#7b8794;padding:.5rem .4rem;border-bottom:1px solid #eef0f3}
    .lead-table td{padding:.4rem .4rem;border-bottom:1px solid #f4f5f8;vertical-align:middle}
    .lead-table tr:last-child td{border-bottom:0}
    .lead-table tbody tr{transition:background .12s}
    .lead-table tbody tr:hover{background:#f8f7ff}
    .who{display:flex;align-items:center;gap:.6rem;min-width:0}
    .av{flex:0 0 30px;height:30px;border-radius:50%;display:grid;place-items:center;font-size:.76rem;font-weight:700;color:#fff;background:linear-gradient(135deg,var(--a1),var(--a2))}
    .who b{display:block;color:#1f2933}
    .who small{color:#7b8794}
    .pill-s{display:inline-block;padding:.15rem .6rem;border-radius:999px;font-size:.74rem;font-weight:700;background:#eef0f3;color:#52606d;white-space:nowrap}
    .pill-s.new{background:#e1efff;color:#1d4e9e}.pill-s.contacted{background:#fff1d6;color:#9a5b00}.pill-s.qualified{background:#e1f5ea;color:#0b7a4b}
    .score{display:flex;align-items:center;gap:.45rem;min-width:90px}
    .score i{flex:1;height:6px;border-radius:3px;background:#eef0f3;overflow:hidden}
    .score em{display:block;height:100%;border-radius:3px}
    .score b{font-size:.8rem;color:#1F1A5C;min-width:1.6rem;text-align:right}
    .timeline{position:relative;margin:.9rem 0 0;padding:0;list-style:none}
    .timeline::before{content:"";position:absolute;left:3.35rem;top:.3rem;bottom:.3rem;width:2px;background:#eef0f3}
    .timeline li{position:relative;display:grid;grid-template-columns:2.6rem 1fr;gap:1.3rem;padding:.25rem 0}
    .timeline time{font-size:.8rem;font-weight:700;color:#52606d;padding-top:.1rem}
    .timeline li::after{content:"";position:absolute;left:3.07rem;top:.62rem;width:10px;height:10px;border-radius:50%;background:var(--c);box-shadow:0 0 0 3px #fff,0 0 0 5px color-mix(in srgb,var(--c) 25%,#fff)}
    .timeline .t-k{display:inline-block;margin-bottom:.1rem;font-size:.68rem;font-weight:700;letter-spacing:.05em;text-transform:uppercase;color:var(--c)}
    .timeline b{display:block;font-size:.88rem;color:#1f2933}
    .timeline small{color:#7b8794;font-size:.78rem}
    .act-row{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:.4rem;margin-top:.6rem}
    .act-row div{padding:.35rem;border-radius:12px;background:#f6f8fc;text-align:center}
    .act-row strong{display:block;font-size:1.05rem;color:#1F1A5C}
    .act-row span{font-size:.74rem;color:#7b8794}
    .deal{display:flex;flex-direction:column;gap:.25rem;padding:.55rem .75rem;margin-top:.45rem;border:1px solid #eceef5;border-radius:14px;transition:border-color .15s,box-shadow .15s}
    .deal:hover{border-color:#cfc9f7;box-shadow:0 10px 22px -16px #5B4BDB}
    .deal-top{display:flex;justify-content:space-between;gap:.8rem;align-items:baseline}
    .deal-top b{color:#1f2933;font-size:.92rem}
    .deal-top strong{color:#1F1A5C;font-size:1rem;white-space:nowrap}
    .deal small{color:#7b8794;font-size:.78rem}
    .chance{display:flex;align-items:center;gap:.5rem;font-size:.76rem;color:#52606d}
    .chance i{flex:1;height:6px;border-radius:3px;background:#eef0f3;overflow:hidden}
    .chance em{display:block;height:100%;border-radius:3px;background:linear-gradient(90deg,#5B4BDB,#2f80ed)}
    .camp{display:flex;align-items:center;gap:.8rem;padding:.45rem 0;border-top:1px solid #f0f2f6}
    .camp:first-of-type{border-top:0}
    .ring{flex:0 0 44px;height:44px;border-radius:50%;display:grid;place-items:center;background:conic-gradient(var(--c) calc(var(--p) * 1%),#eef0f3 0)}
    .ring span{width:34px;height:34px;font-size:.7rem;border-radius:50%;background:#fff;display:grid;place-items:center;font-size:.76rem;font-weight:800;color:#1F1A5C}
    .camp b{display:block;color:#1f2933;font-size:.9rem}
    .camp small{color:#7b8794;font-size:.78rem}
    @media (max-width:1100px){.crm-grid,.crm-grid.even{grid-template-columns:minmax(0,1fr)}}
    @media (max-width:640px){.f-row{grid-template-columns:5rem minmax(0,1fr) 4.2rem;gap:.5rem}.lead-table .hide-s{display:none}}
</style>
