<script setup>
import Modal from '@/Components/Modal.vue';
import { Link } from '@inertiajs/vue3';
import { computed, onMounted, ref } from 'vue';

const props = defineProps({
    profileCompleteness: { type: Object, required: true },
    tenantId: { type: [Number, String], required: true },
});

const show = ref(false);
const incompleteSections = computed(() => props.profileCompleteness.sections.filter(section => !section.complete));

onMounted(() => {
    if (props.profileCompleteness.complete) return;
    const key = `inkubis-profile-reminder:${props.tenantId}:${props.profileCompleteness.score}`;
    if (sessionStorage.getItem(key)) return;
    sessionStorage.setItem(key, 'shown');
    show.value = true;
});
</script>

<template>
    <Modal :show="show" max-width="lg" @close="show = false">
        <div class="overflow-hidden rounded-3xl bg-white">
            <div class="bg-gradient-to-br from-amber-50 via-white to-emerald-50 px-6 py-7 sm:px-8">
                <div class="flex items-start gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-amber-100 text-amber-700">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M5.07 19h13.86a2 2 0 001.73-3L13.73 4a2 2 0 00-3.46 0L3.34 16a2 2 0 001.73 3z" /></svg>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase tracking-[0.22em] text-emerald-700">Tindakan diperlukan</p>
                        <h2 class="mt-1 text-2xl font-black text-slate-900">Profil usaha belum lengkap</h2>
                        <p class="mt-2 text-sm leading-6 text-slate-600">Lengkapi data agar mentor dapat memetakan kebutuhan usaha dan perkembangan inkubasi secara lebih akurat.</p>
                    </div>
                </div>

                <div class="mt-6 rounded-2xl border border-white bg-white/90 p-4 shadow-sm">
                    <div class="flex items-center justify-between gap-4">
                        <span class="text-sm font-bold text-slate-700">Kelengkapan profil</span>
                        <span class="text-2xl font-black text-emerald-700">{{ profileCompleteness.score }}%</span>
                    </div>
                    <div class="mt-3 h-2.5 overflow-hidden rounded-full bg-slate-100">
                        <div class="h-full rounded-full bg-gradient-to-r from-amber-400 to-emerald-600 transition-all" :style="{ width: `${profileCompleteness.score}%` }" />
                    </div>
                </div>

                <div class="mt-5 grid gap-2 sm:grid-cols-2">
                    <div v-for="section in incompleteSections.slice(0, 4)" :key="section.key" class="rounded-xl border border-slate-100 bg-white px-4 py-3">
                        <p class="text-sm font-bold text-slate-800">{{ section.label }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ section.missing.length }} data belum diisi</p>
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 px-6 py-4 sm:flex-row sm:justify-end sm:px-8">
                <button type="button" @click="show = false" class="rounded-xl px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-50">Nanti saja</button>
                <Link :href="route('tenant.profile')" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-emerald-200 transition hover:bg-emerald-800">Lengkapi Profil Usaha</Link>
            </div>
        </div>
    </Modal>
</template>
