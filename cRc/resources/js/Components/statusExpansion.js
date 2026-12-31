import { onMounted, ref, watch } from 'vue';

export function useStatusExpansion() {
    const expanded = ref(false);
    const key = 'crc-status-expanded-' + (import.meta.env.SSR ? '' : location.pathname);
    onMounted(() => {
        try { expanded.value = sessionStorage.getItem(key) === '1'; } catch { /* Keep the current view. */ }
    });
    watch(expanded, value => {
        try { sessionStorage.setItem(key, value ? '1' : '0'); } catch { /* Keep the current view. */ }
    });
    return expanded;
}
