<script setup>
defineProps({
    sections: { type: Array, required: true },
    active: String,
    label: { type: String, required: true },
    links: Boolean,
});
defineEmits(['select']);
</script>

<template>
    <aside class="record-sections" :aria-label="label">
        <h3>Related information</h3>
        <component v-for="section in sections" :key="section.id" :is="links ? 'a' : 'button'"
            :type="links ? undefined : 'button'" :href="links ? '#' + section.id : undefined"
            :aria-current="active === section.id ? 'location' : null" @click.prevent="$emit('select', section.id)">
            {{ section.label }} <span v-if="section.count !== undefined">{{ section.count }}</span>
        </component>
    </aside>
</template>

<style>
.record-sections{padding:1rem .6rem;background:#fafbfe;border-right:1px solid #e3e9f5}
.record-sections h3{font-size:.75rem;color:#66758a;margin:.2rem .5rem .8rem}
.record-sections :is(button,a){display:flex;justify-content:space-between;gap:.5rem;width:100%;border:0;border-radius:7px;background:none;padding:.65rem .5rem;text-align:left;color:#46556b;cursor:pointer;text-decoration:none;font:inherit;font-size:.85rem;box-sizing:border-box}
.record-sections [aria-current]{background:#e9ebee;color:#29313a;font-weight:600}
.record-sections :is(button,a) span{font-size:.75rem}
@media(max-width:640px){
    .record-sections{display:flex;min-width:0;overflow-x:auto;gap:.4rem;border-right:0;border-bottom:1px solid #e3e9f5;padding:.5rem}
    .record-sections h3{display:none}
    .record-sections :is(button,a){width:auto;flex:none;white-space:nowrap}
}
</style>
