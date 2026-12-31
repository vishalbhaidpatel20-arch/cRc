<script setup>
const props = defineProps({ previousUrl: { type: String, default: null }, nextUrl: { type: String, default: null }, type: { type: String, default: 'record' } });
const label = props.type.toLowerCase();
</script>

<template>
    <nav v-if="previousUrl || nextUrl" class="crm-record-navigation" :aria-label="type + ' navigation'">
        <a :href="previousUrl || '#'" :aria-disabled="!previousUrl" :tabindex="previousUrl ? 0 : -1" :aria-label="'Previous ' + label" :title="'Previous ' + label">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 18-6-6 6-6" /></svg>
        </a>
        <a :href="nextUrl || '#'" :aria-disabled="!nextUrl" :tabindex="nextUrl ? 0 : -1" :aria-label="'Next ' + label" :title="'Next ' + label">
            <svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 18 6-6-6-6" /></svg>
        </a>
    </nav>
</template>

<style>
.crm-record-navigation{display:flex;align-items:center;flex:none}.crm-record-navigation a{display:grid;place-items:center;width:38px;height:38px;margin:0;padding:0;border:1px solid #cbd2d9;border-radius:7px;background:#fff;color:#344054;text-decoration:none}.crm-record-navigation a:hover{background:#f1f3f5;color:#26313c}.crm-record-navigation a:first-child{border-radius:7px 0 0 7px}.crm-record-navigation a:last-child{border-left:0;border-radius:0 7px 7px 0}.crm-record-navigation a[aria-disabled=true]{color:#aab1ba;pointer-events:none}.crm-record-navigation svg{width:18px;height:18px;fill:none;stroke:currentColor;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
</style>
