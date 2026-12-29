<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="gs-results" :data-module="model.module">
        <template v-if="model.showQ">
            <p class="gs-empty">Type at least 2 letters to search {{ model.moduleName }}.</p>
        </template><template v-else-if="model.showGroups">
            <p class="gs-empty">Nothing in {{ model.moduleName2 }} matches “{{ model.q }}”.</p>
        </template><template v-else>
            <template v-for="(item1, index1) in model.groupsRows" :key="index1">
                <div class="gs-group">
                    <div class="gs-head"><span>{{ item1.label }}</span><template v-if="item1.showTotal"><a :href="item1.more">All {{ item1.total }}</a></template></div>
                    <template v-for="(item2, index2) in item1.itemsRows" :key="index2">
                        <a class="gs-item" :href="item2.url">
                            <span :class="'gs-ic gs-' + (item2.icon ?? '')"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" v-html="item2.icon2"></svg></span>
                            <span class="gs-tx"><b><span v-html="item2.title"></span></b><template v-if="item2.showSub"><small><span v-html="item2.sub"></span></small></template></span>
                        </a>
                    </template>
                </div>
            </template>
            <template v-if="model.showPreview">
                <a class="gs-all" :href="model.searchUrl">See all results in {{ model.moduleName3 }} &rarr;</a>
            </template>
        </template>
    </div>
</template>
