<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({ stages: { type: Array, default: () => [] } });

const firstStage = props.stages[0] ?? null;
const firstClassical = firstStage?.classicals?.[0] ?? null;
const firstMaterial = firstClassical?.materials?.[0] ?? null;
const selectedStageId = ref(firstStage?.id ?? null);
const selectedClassicalId = ref(firstClassical?.id ?? null);
const selectedMaterialId = ref(firstMaterial?.id ?? null);
const selectedSubmaterialId = ref(firstMaterial?.submaterials?.[0]?.id ?? null);
const classicalModal = ref(false);
const materialModal = ref(false);
const submaterialModal = ref(false);
const confirmation = ref(null);
const deleting = ref(false);

const currentStage = computed(() => props.stages.find(stage => stage.id === selectedStageId.value));
const classicalGroups = computed(() => props.stages.map(stage => ({ name: stage.name, classicals: stage.classicals })));
const currentClassical = computed(() => currentStage.value?.classicals.find(item => item.id === selectedClassicalId.value));
const selectedMaterial = computed(() => {
    for (const stage of props.stages) {
        for (const classical of stage.classicals) {
            const material = classical.materials.find(item => item.id === selectedMaterialId.value);
            if (material) return { ...material, classical };
        }
    }
    return null;
});
const selectedSubmaterial = computed(() => selectedMaterial.value?.submaterials.find(item => item.id === selectedSubmaterialId.value) ?? null);

const classicalForm = useForm({ id: null, learning_stage_id: selectedStageId.value, name: '', description: '' });
const newMaterial = useForm({ learning_classical_id: selectedClassicalId.value, title: '' });
const materialForm = useForm({ learning_classical_id: null, title: '', description: '', is_published: false });
const newSubmaterial = useForm({ learning_material_id: selectedMaterialId.value, title: '' });
const submaterialForm = useForm({ learning_material_id: null, title: '', description: '', is_published: false, lessons: [] });

watch(selectedMaterial, material => {
    if (!material) {
        materialForm.reset();
        selectedSubmaterialId.value = null;
        return;
    }
    materialForm.clearErrors();
    materialForm.learning_classical_id = material.learning_classical_id;
    materialForm.title = material.title;
    materialForm.description = material.description ?? '';
    materialForm.is_published = Boolean(material.is_published);
    if (!material.submaterials.some(item => item.id === selectedSubmaterialId.value)) {
        selectedSubmaterialId.value = material.submaterials[0]?.id ?? null;
    }
}, { immediate: true });

watch(selectedSubmaterial, submaterial => {
    submaterialForm.clearErrors();
    if (!submaterial) {
        submaterialForm.reset();
        return;
    }
    submaterialForm.learning_material_id = submaterial.learning_material_id;
    submaterialForm.title = submaterial.title;
    submaterialForm.description = submaterial.description ?? '';
    submaterialForm.is_published = Boolean(submaterial.is_published);
    submaterialForm.lessons = submaterial.lessons.length
        ? submaterial.lessons.map(lesson => ({ id: lesson.id, title: lesson.title, drive_url: lesson.drive_url ?? '' }))
        : [{ id: null, title: '', drive_url: '' }];
}, { immediate: true });

function selectStage(stage) {
    selectedStageId.value = stage.id;
    selectClassical(stage.classicals[0] ?? null);
}

function selectClassical(classical) {
    selectedClassicalId.value = classical?.id ?? null;
    selectMaterial(classical?.materials?.[0] ?? null);
}

function selectMaterial(material) {
    selectedMaterialId.value = material?.id ?? null;
    selectedSubmaterialId.value = material?.submaterials?.[0]?.id ?? null;
}

function openCreateClassical() {
    classicalForm.reset();
    classicalForm.clearErrors();
    classicalForm.learning_stage_id = selectedStageId.value;
    classicalModal.value = true;
}

function openEditClassical(classical) {
    classicalForm.clearErrors();
    classicalForm.id = classical.id;
    classicalForm.learning_stage_id = classical.learning_stage_id;
    classicalForm.name = classical.name;
    classicalForm.description = classical.description ?? '';
    classicalModal.value = true;
}

function saveClassical() {
    if (classicalForm.processing) return;
    const options = { preserveScroll: true, onSuccess: () => { classicalModal.value = false; } };
    classicalForm.id
        ? classicalForm.patch(route('admin.learning.classicals.update', classicalForm.id), options)
        : classicalForm.post(route('admin.learning.classicals.store'), options);
}

function openCreateMaterial() {
    newMaterial.reset();
    newMaterial.clearErrors();
    newMaterial.learning_classical_id = selectedClassicalId.value ?? currentStage.value?.classicals[0]?.id ?? null;
    materialModal.value = true;
}

function saveNewMaterial() {
    if (newMaterial.processing) return;
    newMaterial.post(route('admin.learning.materials.store'), {
        preserveScroll: true,
        onSuccess: () => { materialModal.value = false; },
    });
}

function saveMaterial(published) {
    if (!selectedMaterial.value || materialForm.processing) return;
    materialForm.is_published = published;
    materialForm.patch(route('admin.learning.materials.update', selectedMaterial.value.id), { preserveScroll: true });
}

function openCreateSubmaterial() {
    if (!selectedMaterial.value) return;
    newSubmaterial.reset();
    newSubmaterial.clearErrors();
    newSubmaterial.learning_material_id = selectedMaterial.value.id;
    submaterialModal.value = true;
}

function saveNewSubmaterial() {
    if (newSubmaterial.processing) return;
    newSubmaterial.post(route('admin.learning.submaterials.store'), {
        preserveScroll: true,
        onSuccess: () => { submaterialModal.value = false; },
    });
}

function saveSubmaterial(published) {
    if (!selectedSubmaterial.value || submaterialForm.processing) return;
    submaterialForm.is_published = published;
    submaterialForm.patch(route('admin.learning.submaterials.update', selectedSubmaterial.value.id), { preserveScroll: true });
}

function addLesson() {
    submaterialForm.lessons.push({ id: null, title: '', drive_url: '' });
}

function requestRemoveLesson(index) {
    confirmation.value = { type: 'lesson', index, title: submaterialForm.lessons[index].title || `Video ${index + 1}` };
}

function requestDelete(type, item) {
    confirmation.value = { type, item, title: item.title ?? item.name };
}

function confirmDelete() {
    const target = confirmation.value;
    if (!target || deleting.value) return;
    if (target.type === 'lesson') {
        submaterialForm.lessons.splice(target.index, 1);
        if (!submaterialForm.lessons.length) addLesson();
        confirmation.value = null;
        return;
    }
    const routes = {
        classical: 'admin.learning.classicals.destroy',
        material: 'admin.learning.materials.destroy',
        submaterial: 'admin.learning.submaterials.destroy',
    };
    deleting.value = true;
    router.delete(route(routes[target.type], target.item.id), {
        preserveScroll: true,
        onSuccess: () => { confirmation.value = null; },
        onFinish: () => { deleting.value = false; },
    });
}

function move(type, item, direction) {
    const routes = {
        classical: 'admin.learning.classicals.move',
        material: 'admin.learning.materials.move',
        submaterial: 'admin.learning.submaterials.move',
    };
    router.patch(route(routes[type], item.id), { direction }, { preserveScroll: true });
}

function moveLesson(index, direction) {
    const target = direction === 'up' ? index - 1 : index + 1;
    if (!submaterialForm.lessons[target]) return;
    [submaterialForm.lessons[index], submaterialForm.lessons[target]] = [submaterialForm.lessons[target], submaterialForm.lessons[index]];
}

function numberForMaterial(material) {
    return `${material.classical.sort_order}.${material.sort_order}`;
}

function numberForSubmaterial(submaterial) {
    return `${numberForMaterial(selectedMaterial.value)}.${submaterial.sort_order}`;
}

const confirmationTitle = computed(() => ({
    lesson: 'Hapus video?',
    submaterial: 'Hapus submateri?',
    material: 'Hapus materi?',
    classical: 'Hapus klasikal?',
}[confirmation.value?.type] ?? 'Hapus data?'));
const confirmationMessage = computed(() => {
    if (confirmation.value?.type === 'classical') return `${confirmation.value.title} beserta seluruh materi, submateri, dan videonya akan dihapus.`;
    if (confirmation.value?.type === 'material') return `${confirmation.value.title} beserta seluruh submateri dan videonya akan dihapus.`;
    if (confirmation.value?.type === 'submaterial') return `${confirmation.value.title} beserta seluruh videonya akan dihapus.`;
    return `${confirmation.value?.title ?? 'Video'} akan dihapus setelah perubahan submateri disimpan.`;
});
</script>

<template>
    <Head title="Kelola Materi" />
    <AuthenticatedLayout>
        <main class="min-h-[calc(100vh-4rem)] bg-gradient-to-br from-emerald-50 via-white to-teal-50 px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <header>
                    <h1 class="text-3xl font-bold text-slate-900">Kelola <span class="text-emerald-600">Materi</span></h1>
                    <p class="mt-2 text-sm text-slate-500 sm:text-base">Kelola klasikal, materi, submateri, dan video untuk setiap tahap inkubasi.</p>
                </header>

                <section class="grid gap-3 md:grid-cols-3" aria-label="Pilih tahap pembelajaran">
                    <button v-for="stage in stages" :key="stage.id" type="button" @click="selectStage(stage)" class="flex min-h-24 items-center gap-4 rounded-2xl border bg-white p-5 text-left transition" :class="stage.id === selectedStageId ? 'border-emerald-500 shadow-sm ring-1 ring-emerald-100' : 'border-slate-200 hover:border-emerald-200'">
                        <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-50 text-emerald-600"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg></span>
                        <span class="min-w-0 flex-1"><span class="block font-bold text-slate-900">{{ stage.name }}</span><span class="mt-1 block text-sm text-slate-500 line-clamp-2">{{ stage.description }}</span></span>
                        <span class="h-5 w-5 rounded-full border-2" :class="stage.id === selectedStageId ? 'border-emerald-500 bg-emerald-500 ring-4 ring-emerald-50' : 'border-slate-300'" />
                    </button>
                </section>

                <div class="flex justify-end">
                    <button type="button" :disabled="!currentStage?.classicals.length" @click="openCreateMaterial" class="inline-flex w-full items-center justify-center gap-2 rounded-xl bg-emerald-600 px-5 py-3 text-sm font-bold text-white shadow-sm hover:bg-emerald-700 disabled:cursor-not-allowed disabled:opacity-50 sm:w-auto"><span class="text-xl leading-none">+</span> Tambah Materi</button>
                </div>

                <div class="grid gap-5 lg:grid-cols-[minmax(300px,0.72fr)_minmax(0,1.45fr)]">
                    <section class="self-start rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6 lg:sticky lg:top-5">
                        <div class="mb-5 flex items-start justify-between gap-3">
                            <div><h2 class="text-xl font-bold text-slate-900">Daftar Materi {{ currentStage?.name }}</h2><p class="mt-1 text-xs text-slate-500">Nomor mengikuti urutan yang tersimpan.</p></div>
                            <button type="button" @click="openCreateClassical" class="shrink-0 rounded-lg border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700 hover:bg-emerald-50">+ Klasikal</button>
                        </div>

                        <div v-if="!currentStage?.classicals.length" class="rounded-2xl border border-dashed border-slate-300 p-8 text-center text-sm text-slate-500">Belum ada klasikal pada tahap ini.</div>
                        <div v-else class="space-y-3">
                            <article v-for="classical in currentStage.classicals" :key="classical.id" class="overflow-hidden rounded-2xl border" :class="classical.id === selectedClassicalId ? 'border-emerald-200' : 'border-slate-200'">
                                <div class="flex items-center gap-2 bg-white p-3">
                                    <button type="button" @click="selectClassical(classical)" class="min-w-0 flex-1 text-left font-bold text-slate-800"><span class="mr-2 text-emerald-600">{{ classical.sort_order }}</span>{{ classical.name }}</button>
                                    <button type="button" title="Naikkan klasikal" :disabled="classical.sort_order === 1" @click="move('classical', classical, 'up')" class="p-1 text-slate-400 hover:text-emerald-700 disabled:opacity-25">↑</button>
                                    <button type="button" title="Turunkan klasikal" :disabled="classical.sort_order === currentStage.classicals.length" @click="move('classical', classical, 'down')" class="p-1 text-slate-400 hover:text-emerald-700 disabled:opacity-25">↓</button>
                                    <button type="button" title="Ubah klasikal" @click="openEditClassical(classical)" class="p-1 text-slate-500 hover:text-emerald-700">✎</button>
                                    <button type="button" title="Hapus klasikal" @click="requestDelete('classical', classical)" class="p-1 text-red-500">×</button>
                                </div>
                                <div v-if="classical.id === selectedClassicalId" class="space-y-1 border-t border-slate-100 bg-slate-50/60 p-2">
                                    <p v-if="!classical.materials.length" class="px-3 py-4 text-sm text-slate-500">Belum ada materi.</p>
                                    <div v-for="material in classical.materials" :key="material.id" class="flex items-center gap-2 rounded-xl px-3 py-2.5" :class="material.id === selectedMaterialId ? 'bg-emerald-50 text-emerald-900' : 'bg-white text-slate-700'">
                                        <button type="button" @click="selectMaterial(material)" class="min-w-0 flex-1 truncate text-left text-sm font-medium"><span class="mr-2 text-slate-400">{{ classical.sort_order }}.{{ material.sort_order }}</span>{{ material.title }}</button>
                                        <span v-if="!material.is_published" class="rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Draf</span>
                                        <button type="button" title="Naikkan materi" :disabled="material.sort_order === 1" @click="move('material', material, 'up')" class="text-slate-400 disabled:opacity-20">↑</button>
                                        <button type="button" title="Turunkan materi" :disabled="material.sort_order === classical.materials.length" @click="move('material', material, 'down')" class="text-slate-400 disabled:opacity-20">↓</button>
                                        <button type="button" title="Hapus materi" @click="requestDelete('material', material)" class="text-red-500">×</button>
                                    </div>
                                </div>
                            </article>
                        </div>
                    </section>

                    <section class="rounded-3xl border border-slate-100 bg-white p-5 shadow-sm sm:p-6">
                        <div v-if="!selectedMaterial" class="flex min-h-96 items-center justify-center text-center"><div><div class="mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-600">＋</div><h2 class="font-bold text-slate-800">Pilih atau tambah materi</h2></div></div>
                        <div v-else class="space-y-6">
                            <form class="space-y-4" @submit.prevent="saveMaterial(materialForm.is_published)">
                                <div class="flex flex-wrap items-start justify-between gap-3"><div><p class="text-sm font-bold text-emerald-600">Materi {{ numberForMaterial(selectedMaterial) }}</p><h2 class="mt-1 text-2xl font-bold text-slate-900">{{ selectedMaterial.title }}</h2></div><span class="rounded-full px-3 py-1 text-xs font-bold" :class="selectedMaterial.is_published ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ selectedMaterial.is_published ? 'Terbit' : 'Draf' }}</span></div>
                                <div class="grid gap-4 sm:grid-cols-2">
                                    <div class="sm:col-span-2"><label for="material-title" class="mb-1 block text-sm font-semibold text-slate-700">Nama materi</label><input id="material-title" v-model="materialForm.title" type="text" maxlength="180" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500"><InputError :message="materialForm.errors.title" /></div>
                                    <div><label for="material-classical" class="mb-1 block text-sm font-semibold text-slate-700">Klasikal</label><select id="material-classical" v-model="materialForm.learning_classical_id" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500"><optgroup v-for="group in classicalGroups" :key="group.name" :label="group.name"><option v-for="classical in group.classicals" :key="classical.id" :value="classical.id">{{ classical.name }}</option></optgroup></select></div>
                                    <div class="sm:col-span-2"><label for="material-description" class="mb-1 block text-sm font-semibold text-slate-700">Deskripsi</label><textarea id="material-description" v-model="materialForm.description" rows="3" maxlength="5000" class="w-full rounded-xl border-slate-200 focus:border-emerald-500 focus:ring-emerald-500" /></div>
                                </div>
                                <InputError :message="materialForm.errors.is_published" />
                                <div class="flex flex-col-reverse gap-3 sm:flex-row sm:justify-end"><button type="button" :disabled="materialForm.processing" @click="saveMaterial(false)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 disabled:opacity-50">Simpan Draf</button><button type="button" :disabled="materialForm.processing" @click="saveMaterial(true)" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50">Terbitkan Materi</button></div>
                            </form>

                            <div class="border-t border-slate-200 pt-6">
                                <div class="mb-4 flex flex-wrap items-center justify-between gap-3"><div><h3 class="text-xl font-bold text-slate-900">Submateri</h3><p class="mt-1 text-sm text-slate-500">Pilih submateri untuk mengatur judul dan link videonya.</p></div><button type="button" @click="openCreateSubmaterial" class="rounded-xl bg-emerald-50 px-4 py-2.5 text-sm font-bold text-emerald-700 hover:bg-emerald-100">+ Tambah Submateri</button></div>

                                <div v-if="!selectedMaterial.submaterials.length" class="rounded-2xl border border-dashed border-slate-300 p-7 text-center text-sm text-slate-500">Belum ada submateri.</div>
                                <div v-else class="grid gap-4 xl:grid-cols-[260px_minmax(0,1fr)]">
                                    <div class="space-y-2">
                                        <div v-for="submaterial in selectedMaterial.submaterials" :key="submaterial.id" class="flex items-center gap-2 rounded-xl border p-2" :class="submaterial.id === selectedSubmaterialId ? 'border-emerald-300 bg-emerald-50' : 'border-slate-200'">
                                            <button type="button" @click="selectedSubmaterialId = submaterial.id" class="min-w-0 flex-1 text-left text-sm"><span class="block text-xs font-bold text-emerald-600">{{ numberForSubmaterial(submaterial) }}</span><span class="mt-1 block truncate font-semibold text-slate-800">{{ submaterial.title }}</span><span v-if="!submaterial.is_published" class="mt-1 inline-flex rounded-full bg-amber-50 px-2 py-0.5 text-[10px] font-bold text-amber-700">Draf</span></button>
                                            <div class="flex flex-col text-xs"><button type="button" :disabled="submaterial.sort_order === 1" @click="move('submaterial', submaterial, 'up')" class="text-slate-400 disabled:opacity-20">↑</button><button type="button" :disabled="submaterial.sort_order === selectedMaterial.submaterials.length" @click="move('submaterial', submaterial, 'down')" class="text-slate-400 disabled:opacity-20">↓</button><button type="button" @click="requestDelete('submaterial', submaterial)" class="text-red-500">×</button></div>
                                        </div>
                                    </div>

                                    <form v-if="selectedSubmaterial" class="rounded-2xl border border-slate-200 p-4 sm:p-5" @submit.prevent="saveSubmaterial(submaterialForm.is_published)">
                                        <div class="mb-4 flex flex-wrap items-start justify-between gap-3"><div><p class="text-xs font-bold text-emerald-600">Submateri {{ numberForSubmaterial(selectedSubmaterial) }}</p><h4 class="mt-1 text-lg font-bold text-slate-900">{{ selectedSubmaterial.title }}</h4></div><span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="selectedSubmaterial.is_published ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ selectedSubmaterial.is_published ? 'Terbit' : 'Draf' }}</span></div>
                                        <div class="space-y-4">
                                            <div><label for="submaterial-title" class="mb-1 block text-sm font-semibold text-slate-700">Judul submateri</label><input id="submaterial-title" v-model="submaterialForm.title" type="text" maxlength="180" class="w-full rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"><InputError :message="submaterialForm.errors.title" /></div>
                                            <div><label for="submaterial-description" class="mb-1 block text-sm font-semibold text-slate-700">Deskripsi singkat</label><textarea id="submaterial-description" v-model="submaterialForm.description" rows="2" maxlength="5000" class="w-full rounded-xl border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500" /></div>
                                        </div>

                                        <div class="mt-5 border-t border-slate-100 pt-5">
                                            <h5 class="font-bold text-slate-900">Daftar Video</h5><p class="mt-1 text-xs text-slate-500">Masukkan judul dan link file Google Drive.</p>
                                            <InputError class="mt-2" :message="submaterialForm.errors.lessons || submaterialForm.errors.is_published" />
                                            <div class="mt-4 space-y-3">
                                                <div v-for="(lesson, index) in submaterialForm.lessons" :key="lesson.id ?? `new-${index}`" class="rounded-xl border border-slate-200 p-3">
                                                    <div class="grid gap-3 sm:grid-cols-[minmax(0,0.9fr)_minmax(0,1.1fr)_auto] sm:items-start">
                                                        <div><label :for="`lesson-title-${index}`" class="mb-1 block text-xs font-semibold text-slate-600">Judul video {{ numberForSubmaterial(selectedSubmaterial) }}.{{ index + 1 }}</label><input :id="`lesson-title-${index}`" v-model="lesson.title" type="text" maxlength="180" class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"><InputError :message="submaterialForm.errors[`lessons.${index}.title`]" /></div>
                                                        <div><label :for="`lesson-url-${index}`" class="mb-1 block text-xs font-semibold text-slate-600">Link Google Drive</label><input :id="`lesson-url-${index}`" v-model="lesson.drive_url" type="url" placeholder="https://drive.google.com/file/d/.../view" class="w-full rounded-lg border-slate-200 text-sm focus:border-emerald-500 focus:ring-emerald-500"><InputError :message="submaterialForm.errors[`lessons.${index}.drive_url`]" /></div>
                                                        <div class="flex items-center gap-2 pt-1 sm:pt-6"><button type="button" title="Naikkan video" :disabled="index === 0" @click="moveLesson(index, 'up')" class="text-slate-400 disabled:opacity-20">↑</button><button type="button" title="Turunkan video" :disabled="index === submaterialForm.lessons.length - 1" @click="moveLesson(index, 'down')" class="text-slate-400 disabled:opacity-20">↓</button><button type="button" @click="requestRemoveLesson(index)" class="text-sm font-bold text-red-500">Hapus</button></div>
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="button" @click="addLesson" class="mt-3 w-full rounded-xl border border-dashed border-emerald-300 px-4 py-3 text-sm font-bold text-emerald-700 hover:bg-emerald-50">+ Tambah Video</button>
                                        </div>

                                        <div class="mt-5 flex flex-col-reverse gap-3 border-t border-slate-100 pt-5 sm:flex-row sm:justify-end"><button type="button" :disabled="submaterialForm.processing" @click="saveSubmaterial(false)" class="rounded-xl border border-slate-300 px-4 py-2.5 text-sm font-bold text-slate-700 disabled:opacity-50">Simpan Draf</button><button type="button" :disabled="submaterialForm.processing" @click="saveSubmaterial(true)" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white disabled:opacity-50">{{ submaterialForm.processing ? 'Menyimpan...' : 'Simpan dan Terbitkan' }}</button></div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </section>
                </div>
            </div>
        </main>
    </AuthenticatedLayout>

    <Modal :show="classicalModal" max-width="lg" :closeable="!classicalForm.processing" @close="classicalModal = false"><form class="space-y-4 p-6" @submit.prevent="saveClassical"><div><h2 class="text-xl font-bold text-slate-900">{{ classicalForm.id ? 'Ubah Klasikal' : 'Tambah Klasikal' }}</h2><p class="mt-1 text-sm text-slate-500">Klasikal berada di tahap {{ currentStage?.name }}.</p></div><div><label for="classical-name" class="mb-1 block text-sm font-semibold">Nama klasikal</label><input id="classical-name" v-model="classicalForm.name" autofocus type="text" class="w-full rounded-xl border-slate-200"><InputError :message="classicalForm.errors.name" /></div><div><label for="classical-description" class="mb-1 block text-sm font-semibold">Deskripsi</label><textarea id="classical-description" v-model="classicalForm.description" rows="3" class="w-full rounded-xl border-slate-200" /></div><div class="flex justify-end gap-3"><button type="button" @click="classicalModal = false" class="rounded-xl border px-4 py-2 text-sm font-bold">Batal</button><button type="submit" :disabled="classicalForm.processing" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white">Simpan Klasikal</button></div></form></Modal>

    <Modal :show="materialModal" max-width="lg" :closeable="!newMaterial.processing" @close="materialModal = false"><form class="space-y-4 p-6" @submit.prevent="saveNewMaterial"><div><h2 class="text-xl font-bold text-slate-900">Tambah Materi</h2><p class="mt-1 text-sm text-slate-500">Materi baru dibuat sebagai draf.</p></div><div><label for="new-material-classical" class="mb-1 block text-sm font-semibold">Klasikal</label><select id="new-material-classical" v-model="newMaterial.learning_classical_id" class="w-full rounded-xl border-slate-200"><option v-for="classical in currentStage?.classicals ?? []" :key="classical.id" :value="classical.id">{{ classical.name }}</option></select><InputError :message="newMaterial.errors.learning_classical_id" /></div><div><label for="new-material-title" class="mb-1 block text-sm font-semibold">Nama materi</label><input id="new-material-title" v-model="newMaterial.title" autofocus type="text" class="w-full rounded-xl border-slate-200"><InputError :message="newMaterial.errors.title" /></div><div class="flex justify-end gap-3"><button type="button" @click="materialModal = false" class="rounded-xl border px-4 py-2 text-sm font-bold">Batal</button><button type="submit" :disabled="newMaterial.processing" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white">Tambah Materi</button></div></form></Modal>

    <Modal :show="submaterialModal" max-width="lg" :closeable="!newSubmaterial.processing" @close="submaterialModal = false"><form class="space-y-4 p-6" @submit.prevent="saveNewSubmaterial"><div><h2 class="text-xl font-bold text-slate-900">Tambah Submateri</h2><p class="mt-1 text-sm text-slate-500">Tambahkan kelompok pembahasan di dalam {{ selectedMaterial?.title }}.</p></div><div><label for="new-submaterial-title" class="mb-1 block text-sm font-semibold">Judul submateri</label><input id="new-submaterial-title" v-model="newSubmaterial.title" autofocus type="text" class="w-full rounded-xl border-slate-200"><InputError :message="newSubmaterial.errors.title" /></div><div class="flex justify-end gap-3"><button type="button" @click="submaterialModal = false" class="rounded-xl border px-4 py-2 text-sm font-bold">Batal</button><button type="submit" :disabled="newSubmaterial.processing" class="rounded-xl bg-emerald-600 px-4 py-2 text-sm font-bold text-white">Tambah Submateri</button></div></form></Modal>

    <ConfirmDialog :show="!!confirmation" :title="confirmationTitle" :message="confirmationMessage" action="Hapus" :processing="deleting" @close="confirmation = null" @confirm="confirmDelete" />
</template>
