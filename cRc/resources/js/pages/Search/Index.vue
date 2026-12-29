<script setup>
import SearchResults from '../../Components/Search/Results.vue';
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <div class="card search-page" data-region="results">
        <h2 style="margin:0 0 .2rem">Search {{ model.moduleName }}</h2>
        <template v-if="model.showQ"><p class="muted" style="margin:0 0 .6rem">Results for “{{ model.q }}”<template v-if="model.showModule"> (sample data)</template></p></template>
        <SearchResults :model="model.results" />
    </div>
</template>
