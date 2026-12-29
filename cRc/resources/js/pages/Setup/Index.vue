<script setup>
import { computed, ref } from 'vue';

const props = defineProps({ model: { type: Object, required: true } });
const query = ref('');
const groups = computed(() => {
    const text = query.value.trim().toLowerCase();
    return props.model.groupsRows.map(group => ({
        ...group,
        itemsRows: group.itemsRows.filter(item => item.label.includes(text)),
    })).filter(group => group.itemsRows.length);
});
</script>

<template>
    <div class="setup-top">
        <h2>Setup</h2>
        <label class="setup-search">
            <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/></svg>
            <input type="search" placeholder="Search Setup" aria-label="Search Setup" v-model="query" data-setup-search autocomplete="off">
        </label>
        <span class="setup-key"><i></i> Grey items are coming soon</span>
    </div>

    <div class="setup-grid">
        <template v-for="(item1, index1) in groups" :key="index1">
            <section class="setup-card">
                <h3><span><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item1.icon"></svg></span>{{ item1.title }}</h3>
                <ul>
                    <template v-for="(item2, index2) in item1.itemsRows" :key="index2">
                        <li :data-setup-item="item2.label">
                            <template v-if="item2.showUrl">
                                <a :href="item2.url">{{ item2.label2 }}</a>
                            </template><template v-else>
                                <span class="soon" :title="(item2.label3 ?? '') + ': coming soon'">{{ item2.label4 }}<template v-if="item2.showNew"><span class="spark" aria-hidden="true">✦</span></template></span>
                            </template>
                        </li>
                    </template>
                </ul>
            </section>
        </template>
    </div>
    <p class="setup-none">Nothing in Setup matches that.</p>
</template>

<style>

    /* Full page width (like the dashboards), cards in even rows (user: "arrange this all properly"). */
    main:has(.setup-grid){max-width:none;padding:0 1.5rem}
    .setup-top{display:flex;align-items:center;gap:1.2rem;flex-wrap:wrap;margin:.4rem 0 1rem}
    .setup-top .setup-key{margin-left:auto;display:flex;align-items:center;gap:.4rem;font-size:.8rem;color:#7b8794}
    .setup-top .setup-key i{width:8px;height:8px;border-radius:50%;background:#cbd2d9}
    .setup-top h2{margin:0;font-size:1.45rem;color:#1F1A5C}
    .setup-search{position:relative;width:min(380px,100%)}
    .setup-search svg{position:absolute;left:.75rem;top:50%;transform:translateY(-50%);color:#7b8794}
    .setup-search input{width:100%;padding:.6rem .8rem .6rem 2.3rem;border:1px solid #c9cdf5;border-radius:10px;background:#fff;font:inherit;font-size:.92rem;outline:none;transition:border-color .15s,box-shadow .15s}
    .setup-search input:focus{border-color:#5B4BDB;box-shadow:0 0 0 3px #5b4bdb26}
    .setup-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(min(240px,100%),1fr));gap:1rem;align-items:stretch}
    .setup-card{display:flex;flex-direction:column;background:#fff;border:1px solid #eceef5;border-radius:16px;padding:1rem 1.15rem .8rem;box-shadow:0 1px 3px #1f1a5c0d;transition:box-shadow .15s,transform .15s}
    .setup-card:hover{box-shadow:0 12px 28px -18px #1f1a5c66;transform:translateY(-1px)}
    .setup-card h3{display:flex;align-items:center;gap:.6rem;margin:0 0 .5rem;padding-bottom:.55rem;border-bottom:1px solid #f0f2f6;font-size:.98rem;color:#1f2933}
    .setup-card h3 span{flex:none;width:32px;height:32px;border-radius:9px;display:grid;place-items:center;background:#ece9ff;color:#5B4BDB}
    .setup-card ul{margin:0;padding:0 0 0 2.6rem;list-style:none;display:flex;flex-direction:column;gap:.05rem}
    .setup-card li a,.setup-card li span.soon{display:flex;align-items:center;gap:.45rem;padding:.28rem .4rem;margin-left:-.4rem;border-radius:8px;font-size:.9rem}
    .setup-card li a{color:#1F1A5C;font-weight:600;text-decoration:none}
    .setup-card li a::after{content:"›";margin-left:auto;color:#9aa5b1;font-weight:700}
    .setup-card li a:hover{background:#f3f2ff;color:#5B4BDB}
    .setup-card li span.soon{color:#7b8794;cursor:default}
    .setup-card li span.soon::before{content:"";flex:none;width:6px;height:6px;border-radius:50%;background:#cbd2d9}
    .setup-card .spark{color:#f0a23b}
    .setup-none{display:none;color:#7b8794}
    .setup-grid:not(:has(.setup-card:not([hidden]))) + .setup-none{display:block}
</style>
