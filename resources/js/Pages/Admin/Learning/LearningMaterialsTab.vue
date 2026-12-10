<script setup>
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ stages: { type: Array, default: () => [] } });
const videoFolderUrl = 'https://drive.google.com/drive/folders/1pSl5H26bR6Bt6GVyxWY5QfyhsXy5bH5Z';
const currentStage = computed(() => props.stages[0] ?? null);
const firstClassical = props.stages[0]?.classicals?.[0] ?? null;
const openClassicalId = ref(firstClassical?.id ?? null);
const materialModal = ref(false);
const submaterialModal = ref(false);
const materialMode = ref('create');
const submaterialMode = ref('create');
const confirmation = ref(null);
const deleting = ref(false);
const activeMaterial = ref(null);

const materialForm = useForm({ id: null, learning_classical_id: firstClassical?.id ?? null, title: '', description: null, is_published: false });
const submaterialForm = useForm({ id: null, learning_material_id: null, title: '', drive_url: '', description: null, is_published: true, lessons: [] });

const firstLesson = item => item?.lessons?.[0] ?? null;
function toggleClassical(classical) { openClassicalId.value = openClassicalId.value === classical.id ? null : classical.id; }
function openCreateMaterial(classical) {
    materialMode.value = 'create'; materialForm.reset(); materialForm.clearErrors();
    materialForm.learning_classical_id = classical.id; materialForm.is_published = false; materialModal.value = true;
}
function openEditMaterial(classical, material) {
    materialMode.value = 'edit'; materialForm.clearErrors();
    Object.assign(materialForm, { id: material.id, learning_classical_id: classical.id, title: material.title, description: material.description ?? null, is_published: Boolean(material.is_published) });
    materialModal.value = true;
}
function saveMaterial() {
    const options = { preserveScroll: true, onSuccess: () => { materialModal.value = false; } };
    materialMode.value === 'edit' ? materialForm.patch(route('admin.learning.materials.update', materialForm.id), options) : materialForm.post(route('admin.learning.materials.store'), options);
}
function openCreateSubmaterial(classical, material) {
    submaterialMode.value = 'create'; activeMaterial.value = { ...material, classical }; submaterialForm.reset(); submaterialForm.clearErrors();
    submaterialForm.learning_material_id = material.id; submaterialForm.is_published = true; submaterialModal.value = true;
}
function openEditSubmaterial(classical, material, submaterial) {
    submaterialMode.value = 'edit'; activeMaterial.value = { ...material, classical }; submaterialForm.clearErrors();
    const lessons = submaterial.lessons?.map(lesson => ({ id: lesson.id, title: lesson.title, drive_url: lesson.drive_url ?? '' })) ?? [];
    Object.assign(submaterialForm, { id: submaterial.id, learning_material_id: material.id, title: submaterial.title, drive_url: lessons[0]?.drive_url ?? '', description: submaterial.description ?? null, is_published: true, lessons });
    submaterialModal.value = true;
}
function saveSubmaterial() {
    if (submaterialMode.value === 'edit') {
        const lessons = [...submaterialForm.lessons];
        lessons[0] = { ...(lessons[0] ?? { id: null }), title: submaterialForm.title, drive_url: submaterialForm.drive_url };
        submaterialForm.lessons = lessons;
        submaterialForm.patch(route('admin.learning.submaterials.update', submaterialForm.id), { preserveScroll: true, onSuccess: () => { submaterialModal.value = false; } });
    } else {
        submaterialForm.post(route('admin.learning.submaterials.store'), { preserveScroll: true, onSuccess: () => { submaterialModal.value = false; } });
    }
}
function confirmDelete() {
    if (!confirmation.value || deleting.value) return;
    const routes = { material: 'admin.learning.materials.destroy', submaterial: 'admin.learning.submaterials.destroy' };
    deleting.value = true;
    router.delete(route(routes[confirmation.value.type], confirmation.value.item.id), { preserveScroll: true, onSuccess: () => { confirmation.value = null; }, onFinish: () => { deleting.value = false; } });
}
const confirmationTitle = computed(() => confirmation.value?.type === 'material' ? 'Hapus materi?' : 'Hapus sub-bab?');
const confirmationMessage = computed(() => `${confirmation.value?.title ?? 'Item'} beserta seluruh isi di dalamnya akan dihapus.`);
</script>

<template>
    <section aria-labelledby="materials-title" class="space-y-4">
        <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-900"><h2 id="materials-title" class="font-black">Materi & Video</h2><p>Materi menjadi judul bab. Tautan video diletakkan pada sub-bab di bawahnya.</p></div>
        <p v-if="!currentStage?.classicals.length" class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center text-sm text-slate-500">Struktur Klasikal 1–3 belum tersedia.</p>

        <article v-for="classical in currentStage?.classicals ?? []" :key="classical.id" class="overflow-hidden rounded-3xl border bg-white shadow-sm" :class="openClassicalId === classical.id ? 'border-emerald-300' : 'border-slate-200'">
            <button type="button" class="flex w-full items-center gap-4 p-5 text-left sm:p-6" @click="toggleClassical(classical)">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl font-black" :class="openClassicalId === classical.id ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700'">{{ classical.sort_order }}</span>
                <span class="min-w-0 flex-1"><span class="block text-lg font-black text-slate-900">{{ classical.name }}</span><span class="mt-1 block text-sm text-slate-500">{{ classical.materials.length }} materi</span></span>
                <span class="text-slate-400">{{ openClassicalId === classical.id ? '⌃' : '⌄' }}</span>
            </button>
            <div v-if="openClassicalId === classical.id" class="space-y-4 border-t border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                <p v-if="!classical.materials.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada materi di {{ classical.name }}.</p>
                <article v-for="material in classical.materials" :key="material.id" class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
                    <div class="flex flex-col gap-4 p-4 sm:flex-row sm:items-center sm:p-5">
                        <span class="flex h-11 min-w-11 shrink-0 items-center justify-center rounded-xl bg-emerald-50 px-1 text-xs font-black text-emerald-700">{{ classical.sort_order }}.{{ material.sort_order }}</span>
                        <div class="min-w-0 flex-1"><h3 class="font-bold text-slate-900">{{ material.title }}</h3><p class="mt-1 text-xs text-slate-500">{{ material.submaterials.length }} sub-bab video</p></div>
                        <div class="flex gap-2"><button type="button" @click="openEditMaterial(classical, material)" class="rounded-xl border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700">Edit</button><button type="button" @click="confirmation = { type: 'material', item: material, title: material.title }" class="rounded-xl border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></div>
                    </div>
                    <div v-if="material.submaterials.length" class="space-y-2 border-t border-slate-100 bg-slate-50/50 p-4 sm:pl-20">
                        <div v-for="submaterial in material.submaterials" :key="submaterial.id" class="flex flex-col gap-3 rounded-xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-center">
                            <span class="rounded-lg bg-slate-100 px-2.5 py-1.5 text-xs font-black text-slate-600">{{ classical.sort_order }}.{{ material.sort_order }}.{{ submaterial.sort_order }}</span>
                            <div class="min-w-0 flex-1"><p class="text-sm font-bold text-slate-800">{{ submaterial.title }}</p><p class="mt-1 text-xs text-slate-500">Sub-bab dari {{ material.title }}</p></div>
                            <div class="flex flex-wrap gap-2"><a v-if="firstLesson(submaterial)?.drive_url" :href="firstLesson(submaterial).drive_url" target="_blank" rel="noopener noreferrer" class="rounded-lg bg-blue-50 px-3 py-2 text-xs font-bold text-blue-700">Buka link ↗</a><button type="button" @click="openEditSubmaterial(classical, material, submaterial)" class="rounded-lg border border-slate-300 px-3 py-2 text-xs font-bold text-slate-700">Edit</button><button type="button" @click="confirmation = { type: 'submaterial', item: submaterial, title: submaterial.title }" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></div>
                        </div>
                    </div>
                    <div class="border-t border-slate-100 p-4 text-right"><button type="button" @click="openCreateSubmaterial(classical, material)" class="rounded-xl border border-emerald-300 px-4 py-2.5 text-sm font-bold text-emerald-700">+ Tambah Sub-bab</button></div>
                </article>
                <button type="button" @click="openCreateMaterial(classical)" class="flex w-full items-center justify-center gap-2 rounded-2xl border border-dashed border-emerald-300 bg-white px-5 py-4 text-sm font-black text-emerald-700">+ Tambah Materi</button>
            </div>
        </article>
    </section>

    <Modal :show="materialModal" max-width="xl" :closeable="!materialForm.processing" @close="materialModal = false">
        <form class="space-y-5 p-6 sm:p-7" @submit.prevent="saveMaterial">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-600">Materi</p><h2 class="mt-1 text-2xl font-bold text-slate-900">{{ materialMode === 'edit' ? 'Ubah Materi' : 'Tambah Materi' }}</h2></div>
            <div><label for="material-title" class="mb-1.5 block text-sm font-bold text-slate-700">Nama materi</label><input id="material-title" v-model="materialForm.title" required maxlength="180" class="w-full rounded-xl border-slate-200" placeholder="Contoh: Perizinan BPOM"><InputError :message="materialForm.errors.title" /></div>
            <div><label for="material-classical" class="mb-1.5 block text-sm font-bold text-slate-700">Klasikal</label><select id="material-classical" v-model="materialForm.learning_classical_id" required class="w-full rounded-xl border-slate-200"><option v-for="classical in currentStage?.classicals ?? []" :key="classical.id" :value="classical.id">{{ classical.name }}</option></select><InputError :message="materialForm.errors.learning_classical_id" /></div>
            <div class="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end"><button type="button" @click="materialModal = false" class="rounded-xl border px-4 py-2.5 text-sm font-bold">Batal</button><button type="submit" :disabled="materialForm.processing" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">Simpan Materi</button></div>
        </form>
    </Modal>

    <Modal :show="submaterialModal" max-width="xl" :closeable="!submaterialForm.processing" @close="submaterialModal = false">
        <form class="space-y-5 p-6 sm:p-7" @submit.prevent="saveSubmaterial">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-600">Sub-bab & video</p><h2 class="mt-1 text-2xl font-bold text-slate-900">{{ submaterialMode === 'edit' ? 'Ubah Sub-bab' : 'Tambah Sub-bab' }}</h2></div>
            <div class="rounded-xl bg-slate-50 p-4 text-sm"><strong>{{ activeMaterial?.classical?.name }}</strong> · {{ activeMaterial?.title }}</div>
            <div><label for="submaterial-title" class="mb-1.5 block text-sm font-bold text-slate-700">Nama sub-bab</label><input id="submaterial-title" v-model="submaterialForm.title" required maxlength="180" class="w-full rounded-xl border-slate-200"><InputError :message="submaterialForm.errors.title" /></div>
            <div><label for="submaterial-link" class="mb-1.5 block text-sm font-bold text-slate-700">Link materi Google Drive</label><input id="submaterial-link" v-model="submaterialForm.drive_url" required type="url" class="w-full rounded-xl border-slate-200" placeholder="https://drive.google.com/file/d/ID_FILE/view"><p class="mt-2 text-xs text-slate-500">Gunakan link satu file, bukan link folder.</p><InputError :message="submaterialForm.errors.drive_url || submaterialForm.errors['lessons.0.drive_url'] || submaterialForm.errors.is_published" /></div>
            <a :href="videoFolderUrl" target="_blank" rel="noopener noreferrer" class="inline-flex rounded-xl bg-blue-50 px-4 py-2.5 text-sm font-bold text-blue-700">Buka folder video ↗</a>
            <div class="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end"><button type="button" @click="submaterialModal = false" class="rounded-xl border px-4 py-2.5 text-sm font-bold">Batal</button><button type="submit" :disabled="submaterialForm.processing" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">Simpan Sub-bab</button></div>
        </form>
    </Modal>

    <ConfirmDialog :show="!!confirmation" :title="confirmationTitle" :message="confirmationMessage" action="Hapus" :processing="deleting" @close="confirmation = null" @confirm="confirmDelete" />
</template>
