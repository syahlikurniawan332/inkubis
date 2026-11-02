<script setup>
import { onMounted, onUnmounted, ref } from 'vue';
import { router } from '@inertiajs/vue3';
import { notification, notify } from '@/notifications';
const props = defineProps({ initialFlash: Object });
const destination = ref('body');
let observer;
let stopSuccess, stopError;
function locateDialog() {
    const dialogs = document.querySelectorAll('dialog[open]');
    destination.value = dialogs.length ? dialogs[dialogs.length - 1] : 'body';
}
function flash(data) {
    if (data?.error) notify(data.error, 'error');
    else if (data?.success) notify(data.success);
}
onMounted(() => {
    observer = new MutationObserver(locateDialog);
    observer.observe(document.body, { subtree: true, childList: true, attributes: true, attributeFilter: ['open'] });
    locateDialog();
    flash(props.initialFlash);
    stopSuccess = router.on('success', event => flash(event.detail.page.props.flash));
    stopError = router.on('error', event => {
        if (event.detail.errors.storage) notify(event.detail.errors.storage, 'error');
    });
});
onUnmounted(() => { observer?.disconnect(); stopSuccess?.(); stopError?.(); });
</script>
<template>
    <Teleport :to="destination">
        <div v-if="notification.message" :role="notification.type === 'error' ? 'alert' : 'status'" aria-live="polite"
            class="fixed bottom-5 right-4 left-4 sm:left-auto sm:max-w-md z-[10000] rounded-xl border bg-white p-4 shadow-lg flex items-start gap-4"
            :class="notification.type === 'error' ? 'border-red-300 text-red-800' : 'border-emerald-300 text-emerald-800'">
            <p class="text-sm flex-1">{{ notification.message }}</p>
            <button type="button" aria-label="Tutup notifikasi" @click="notification.message = ''" class="px-2 font-bold">×</button>
        </div>
    </Teleport>
</template>
