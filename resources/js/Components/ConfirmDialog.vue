<script setup>
import Modal from '@/Components/Modal.vue';
defineProps({ show: Boolean, title: String, message: String, action: String, processing: Boolean });
defineEmits(['close', 'confirm']);
</script>
<template>
    <Modal :show="show" max-width="md" :closeable="!processing" :aria-label="title" @close="$emit('close')">
        <div class="p-6 space-y-4">
            <h2 class="text-lg font-bold text-slate-800">{{ title }}</h2>
            <p class="text-sm text-slate-600">{{ message }}</p>
            <slot />
            <div class="flex justify-end gap-3 pt-2">
                <button autofocus type="button" :disabled="processing" @click="$emit('close')" class="rounded-lg border px-4 py-2 text-sm">Batal</button>
                <button type="button" :disabled="processing" @click="$emit('confirm')" class="rounded-lg bg-emerald-700 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">{{ processing ? 'Memproses...' : action }}</button>
            </div>
        </div>
    </Modal>
</template>
