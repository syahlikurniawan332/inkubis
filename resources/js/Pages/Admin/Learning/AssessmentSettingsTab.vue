<script setup>
import { router } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    stages: { type: Array, default: () => [] },
    questionBanks: { type: Array, default: () => [] },
    assessmentSettings: { type: Object, default: () => ({}) },
});
const classicals = computed(() => props.stages[0]?.classicals ?? []);
const materials = computed(() => classicals.value.flatMap(classical => classical.materials));
const forms = ref(Object.fromEntries(materials.value.map(material => {
    const stored = props.assessmentSettings[material.id] ?? {};
    return [material.id, {
        pre_question_count: stored.pre_question_count ?? 10,
        post_question_count: stored.post_question_count ?? 10,
        duration_minutes: stored.duration_minutes ?? 30,
        max_attempts: stored.max_attempts ?? 3,
        passing_score: stored.passing_score ?? 70,
        randomize_questions: stored.randomize_questions ?? true,
        is_active: Boolean(stored.is_active),
    }];
})));
const errors = ref({});
const savingId = ref(null);
const savedActiveStates = ref(Object.fromEntries(materials.value.map(material => [material.id, Boolean(props.assessmentSettings[material.id]?.is_active)])));

function available(materialId) {
    return props.questionBanks
        .filter(bank => bank.learning_material_id === materialId)
        .flatMap(bank => bank.questions)
        .filter(question => question.is_active).length;
}
function save(material) {
    savingId.value = material.id; errors.value[material.id] = {};
    router.patch(route('admin.learning.assessments.update', material.id), forms.value[material.id], {
        preserveScroll: true,
        onSuccess: () => { savedActiveStates.value[material.id] = forms.value[material.id].is_active; },
        onError: validation => { errors.value[material.id] = validation; forms.value[material.id].is_active = savedActiveStates.value[material.id]; },
        onFinish: () => { savingId.value = null; },
    });
}
</script>

<template>
    <section aria-labelledby="assessment-title" class="space-y-4">
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5">
            <p class="text-xs font-black uppercase tracking-[0.16em] text-amber-700">Pengaturan tes</p>
            <h2 id="assessment-title" class="mt-1 text-xl font-black text-slate-900">Pre-test dan Post-test per Materi</h2>
            <p class="mt-1 text-sm leading-6 text-slate-600">Pre-test dan post-test memakai kumpulan soal yang sama dari bank materi. Tes nonaktif tetap terlihat oleh tenant, tetapi tidak dapat dibuka atau dimulai.</p>
        </div>

        <article v-for="classical in classicals" :key="classical.id" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
            <header class="flex items-center gap-4 border-b border-slate-100 p-5 sm:p-6">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-600 font-black text-white">{{ classical.sort_order }}</span>
                <div><h3 class="text-lg font-black text-slate-900">{{ classical.name }}</h3><p class="mt-1 text-sm text-slate-500">{{ classical.materials.length }} materi memiliki pengaturan tes masing-masing</p></div>
            </header>

            <div class="divide-y divide-slate-100">
                <form v-for="material in classical.materials" :key="material.id" class="space-y-5 p-5 sm:p-6" @submit.prevent="save(material)">
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div><p class="text-xs font-black uppercase tracking-[0.14em] text-emerald-600">Materi {{ classical.sort_order }}.{{ material.sort_order }}</p><h4 class="mt-1 text-base font-black text-slate-900">{{ material.title }}</h4><p class="mt-1 text-sm text-slate-500">{{ available(material.id) }} soal aktif dari bank materi</p></div>
                        <span class="w-fit rounded-full px-3 py-1 text-xs font-black" :class="savedActiveStates[material.id] ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">{{ savedActiveStates[material.id] ? 'Aktif' : 'Nonaktif' }}</span>
                    </div>
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        <div><label class="mb-1.5 block text-xs font-black uppercase text-slate-500">Soal Pre-test</label><input v-model.number="forms[material.id].pre_question_count" type="number" min="1" max="100" required class="w-full rounded-xl border-slate-200"><p v-if="errors[material.id]?.pre_question_count" class="mt-1 text-xs text-red-600">{{ errors[material.id].pre_question_count }}</p></div>
                        <div><label class="mb-1.5 block text-xs font-black uppercase text-slate-500">Soal Post-test</label><input v-model.number="forms[material.id].post_question_count" type="number" min="1" max="100" required class="w-full rounded-xl border-slate-200"><p v-if="errors[material.id]?.post_question_count" class="mt-1 text-xs text-red-600">{{ errors[material.id].post_question_count }}</p></div>
                        <div><label class="mb-1.5 block text-xs font-black uppercase text-slate-500">Durasi (menit)</label><input v-model.number="forms[material.id].duration_minutes" type="number" min="5" max="240" required class="w-full rounded-xl border-slate-200"></div>
                        <div><label class="mb-1.5 block text-xs font-black uppercase text-slate-500">Percobaan Post-test</label><input v-model.number="forms[material.id].max_attempts" type="number" min="1" max="20" required class="w-full rounded-xl border-slate-200"></div>
                        <div><label class="mb-1.5 block text-xs font-black uppercase text-slate-500">Nilai lulus</label><div class="relative"><input v-model.number="forms[material.id].passing_score" type="number" min="0" max="100" required class="w-full rounded-xl border-slate-200 pr-9"><span class="absolute right-3 top-2.5 text-sm text-slate-400">%</span></div></div>
                    </div>
                    <div class="grid gap-3 rounded-2xl bg-slate-50 p-4 sm:grid-cols-2">
                        <label class="flex items-center gap-3 text-sm font-bold text-slate-700"><input v-model="forms[material.id].randomize_questions" type="checkbox" class="rounded border-slate-300 text-emerald-600"> Acak urutan soal dan pilihan</label>
                        <div><label class="mb-1 block text-xs font-black uppercase text-slate-500">Akses tenant</label><select v-model="forms[material.id].is_active" class="w-full rounded-xl border-slate-200"><option :value="false">Nonaktif — terlihat tetapi tidak dapat dimulai</option><option :value="true">Aktif — dapat digunakan tenant</option></select></div>
                    </div>
                    <div class="flex justify-end border-t border-slate-100 pt-5"><button type="submit" :disabled="savingId === material.id" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-black text-white disabled:opacity-50">{{ savingId === material.id ? 'Menyimpan...' : 'Simpan Pengaturan Materi' }}</button></div>
                </form>
            </div>
        </article>
    </section>
</template>
