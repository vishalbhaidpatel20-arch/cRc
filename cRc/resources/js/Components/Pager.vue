<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <template v-if="model.showHasPages">
    <div class="pager" style="margin-top:1rem;display:flex;justify-content:space-between;align-items:center;gap:1rem;flex-wrap:wrap">
        <span class="muted">
            <template v-if="model.showTotal">
                Showing {{ model.firstItem }}&ndash;{{ model.lastItem }} of {{ model.total }}
            </template><template v-else>
                No results
            </template>
        </span>
        <div style="display:flex;gap:1rem;align-items:center">
            <template v-if="model.showOnFirstPage">
                <span class="muted">&laquo; Previous</span>
            </template><template v-else>
                <a :href="model.previousPageUrl">&laquo; Previous</a>
            </template>
            <span class="muted">Page {{ model.currentPage }} of {{ model.lastPage }}</span>
            <template v-if="model.showHasMorePages">
                <a :href="model.nextPageUrl">Next &raquo;</a>
            </template><template v-else>
                <span class="muted">Next &raquo;</span>
            </template>
        </div>
    </div>
    </template>
</template>
