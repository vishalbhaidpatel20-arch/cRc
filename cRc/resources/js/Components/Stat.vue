<script setup>
defineProps({ model: { type: Object, required: true } });
</script>

<template>
    <component :is="model.tag" :class="'dstat tone-' + (model.tone ?? '') + (model.active ?? '')" :href="model.href" :aria-current="model.active2" >
        <span class="dstat-ico" aria-hidden="true">
            <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">

                    <template v-if="model.icon === 'inbox'"> <path d="M22 12h-6l-2 3h-4l-2-3H2"/><path d="M5.45 5.11 2 12v6a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-6l-3.45-6.89A2 2 0 0 0 16.76 4H7.24a2 2 0 0 0-1.79 1.11z"/>
                    </template><template v-else-if="model.icon === 'alert'"> <path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"/><path d="M12 9v4"/><path d="M12 17h.01"/>
                    </template><template v-else-if="model.icon === 'clock'"> <circle cx="12" cy="12" r="10"/><path d="M12 6v6l4 2"/>
                    </template><template v-else-if="model.icon === 'chat'"> <path d="M21 11.5a8.4 8.4 0 0 1-12.4 7.4L3 21l1.9-5.4A8.5 8.5 0 1 1 21 11.5z"/>
                    </template><template v-else-if="model.icon === 'bell'"> <path d="M18 8a6 6 0 0 0-12 0c0 7-3 9-3 9h18s-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>
                    </template><template v-else-if="model.icon === 'progress'"> <path d="M20 12a8 8 0 0 1-14 5.3"/><path d="M4 12a8 8 0 0 1 14-5.3"/><path d="M18 3v4h-4"/><path d="M6 21v-4h4"/>
                    </template><template v-else-if="model.icon === 'list'"> <path d="M9 6h11"/><path d="M9 12h11"/><path d="M9 18h11"/><circle cx="4.5" cy="6" r="1"/><circle cx="4.5" cy="12" r="1"/><circle cx="4.5" cy="18" r="1"/>
                    </template><template v-else-if="model.icon === 'check'"> <path d="M20 6 9 17l-5-5"/>
                    </template><template v-else> <path d="M15 5v2"/><path d="M15 11v2"/><path d="M15 17v2"/><path d="M5 5h14a2 2 0 0 1 2 2v3a2 2 0 0 0 0 4v3a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-3a2 2 0 0 0 0-4V7a2 2 0 0 1 2-2z"/>
                </template>
            </svg>
        </span>
        <span class="dstat-body">
            <span class="dstat-n">{{ model.value }}</span>
            <span class="dstat-l">{{ model.label }}</span>
            <template v-if="model.showHint"><span class="dstat-h">{{ model.hint }}</span></template>
        </span>
    </component>
</template>
