<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <svg :class="(model.class ?? '') + ' logo-dance'" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 120" :aria-hidden="model.decorative" :role="model.decorative2" :aria-label="model.decorative3">
        <template v-if="model.showDecorative"><title>cRc, Customer Relationship Console</title></template>
        <rect width="120" height="120" rx="28.5" fill="#534AB7"/>
        <g transform="translate(16.4 37) scale(0.5)">
            <g fill="none" stroke="#FFFFFF" stroke-width="16" stroke-linecap="round" stroke-linejoin="round">
                <path class="ld ld-1" d="M38.9 53.9 A22 22 0 1 0 38.9 82.1"/>
                <path class="ld ld-2" d="M72 0 V90 M72 0 H94 A22 22 0 0 1 94 44 H72 M86 44 L112 90"/>
                <path class="ld ld-3" d="M172.9 53.9 A22 22 0 1 0 172.9 82.1"/>
            </g>
            <circle class="ld ld-4" cx="134" cy="-4" r="8" fill="#FFB84D"/>
        </g>
    </svg>
</template>
