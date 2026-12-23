<script setup>
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    stages: { type: Array, default: () => [] },
    questionBanks: { type: Array, default: () => [] },
});
const classicals = computed(() => props.stages[0]?.classicals ?? []);
const openBankId = ref(props.questionBanks[0]?.id ?? null);
const bankModal = ref(false);
const bankMode = ref('create');
const questionModal = ref(false);
const questionMode = ref('create');
const importModal = ref(false);
const activeBank = ref(null);
const confirmation = ref(null);
const deleting = ref(false);
const importFile = ref(null);
const importLoading = ref(false);
const importSaving = ref(false);
const importError = ref('');
const importPreview = ref(null);

const bankForm = useForm({ id: null, learning_classical_id: classicals.value[0]?.id ?? null, learning_material_id: null });
const questionForm = useForm({ id: null, prompt: '', option_a: '', option_b: '', option_c: '', option_d: '', option_e: '', correct_option: 'A', is_active: true });
const selectedMaterials = computed(() => {
    const materials = classicals.value.find(item => item.id === Number(bankForm.learning_classical_id))?.materials ?? [];
    const usedIds = props.questionBanks.map(bank => bank.learning_material_id);
    return materials.filter(material => material.id === Number(bankForm.learning_material_id) || !usedIds.includes(material.id));
});

function setFirstMaterial() { bankForm.learning_material_id = selectedMaterials.value[0]?.id ?? null; }
function openCreateBank() {
    bankMode.value = 'create'; bankForm.reset(); bankForm.clearErrors(); bankForm.learning_classical_id = classicals.value[0]?.id ?? null; setFirstMaterial(); bankModal.value = true;
}
function openEditBank(bank) {
    bankMode.value = 'edit'; bankForm.clearErrors(); Object.assign(bankForm, { id: bank.id, learning_classical_id: bank.learning_classical_id, learning_material_id: bank.learning_material_id }); bankModal.value = true;
}
function saveBank() {
    const options = { preserveScroll: true, onSuccess: () => { bankModal.value = false; } };
    bankMode.value === 'edit' ? bankForm.patch(route('admin.learning.question-banks.update', bankForm.id), options) : bankForm.post(route('admin.learning.question-banks.store'), options);
}
function openCreateQuestion(bank) {
    activeBank.value = bank; questionMode.value = 'create'; questionForm.reset(); questionForm.clearErrors(); questionForm.correct_option = 'A'; questionForm.is_active = true; questionModal.value = true;
}
function openEditQuestion(bank, question) {
    activeBank.value = bank; questionMode.value = 'edit'; questionForm.clearErrors(); Object.assign(questionForm, { id: question.id, prompt: question.prompt, option_a: question.option_a, option_b: question.option_b, option_c: question.option_c, option_d: question.option_d, option_e: question.option_e, correct_option: question.correct_option, is_active: Boolean(question.is_active) }); questionModal.value = true;
}
function saveQuestion() {
    const options = { preserveScroll: true, onSuccess: () => { questionModal.value = false; } };
    questionMode.value === 'edit' ? questionForm.patch(route('admin.learning.questions.update', questionForm.id), options) : questionForm.post(route('admin.learning.questions.store', activeBank.value.id), options);
}
function openImport(bank) {
    activeBank.value = bank; importFile.value = null; importPreview.value = null; importError.value = ''; importModal.value = true;
}
async function previewImport(event) {
    const file = event.target.files?.[0];
    importFile.value = file ?? null; importPreview.value = null; importError.value = '';
    if (!file) return;
    importLoading.value = true;
    const data = new FormData(); data.append('file', file);
    try {
        const response = await window.axios.post(route('admin.learning.question-import.preview', activeBank.value.id), data, { headers: { 'Content-Type': 'multipart/form-data' } });
        importPreview.value = response.data;
    } catch (error) {
        importError.value = error.response?.data?.errors?.file?.[0] ?? 'Dokumen tidak dapat diproses.';
    } finally { importLoading.value = false; }
}
function saveImport() {
    if (!importPreview.value?.questions?.length || importSaving.value) return;
    importSaving.value = true;
    router.post(route('admin.learning.question-import.store', activeBank.value.id), { questions: importPreview.value.questions }, { preserveScroll: true, onSuccess: () => { importModal.value = false; }, onFinish: () => { importSaving.value = false; } });
}
function confirmDelete() {
    if (!confirmation.value || deleting.value) return;
    deleting.value = true;
    const routeName = confirmation.value.type === 'bank' ? 'admin.learning.question-banks.destroy' : 'admin.learning.questions.destroy';
    router.delete(route(routeName, confirmation.value.item.id), { preserveScroll: true, onSuccess: () => { confirmation.value = null; }, onFinish: () => { deleting.value = false; } });
}
</script>

<template>
    <section aria-labelledby="question-bank-title" class="space-y-4">
        <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-600">Bank soal</p><h2 id="question-bank-title" class="mt-1 text-xl font-black text-slate-900">Soal berdasarkan materi</h2><p class="mt-1 text-sm text-slate-500">Soal dari beberapa materi dapat dipakai bersama dalam tes satu Klasikal.</p></div>
            <button type="button" @click="openCreateBank" class="rounded-xl bg-emerald-600 px-5 py-3 text-sm font-black text-white shadow-sm">+ Buat Bank Soal</button>
        </div>

        <div v-if="!questionBanks.length" class="rounded-3xl border border-dashed border-slate-300 bg-white p-10 text-center"><p class="font-black text-slate-800">Belum ada bank soal</p><p class="mt-1 text-sm text-slate-500">Buat bank soal pertama lalu tambahkan soal manual atau impor dari Word.</p></div>

        <article v-for="bank in questionBanks" :key="bank.id" class="overflow-hidden rounded-3xl border bg-white shadow-sm" :class="openBankId === bank.id ? 'border-emerald-300' : 'border-slate-200'">
            <button type="button" class="flex w-full items-center gap-4 p-5 text-left sm:p-6" @click="openBankId = openBankId === bank.id ? null : bank.id">
                <span class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 font-black text-emerald-700">{{ bank.classical.sort_order }}.{{ bank.material.sort_order }}</span>
                <span class="min-w-0 flex-1"><span class="block text-lg font-black text-slate-900">{{ bank.material.title }}</span><span class="mt-1 block text-sm text-slate-500">{{ bank.classical.name }} · Bank soal satu materi · {{ bank.questions.length }} soal</span></span>
                <span class="text-slate-400">{{ openBankId === bank.id ? '⌃' : '⌄' }}</span>
            </button>

            <div v-if="openBankId === bank.id" class="space-y-4 border-t border-slate-100 bg-slate-50/70 p-4 sm:p-5">
                <div class="flex flex-wrap gap-2">
                    <button type="button" @click="openCreateQuestion(bank)" class="rounded-xl bg-emerald-600 px-4 py-2.5 text-sm font-bold text-white">+ Tambah Soal</button>
                    <button type="button" @click="openImport(bank)" class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-bold text-blue-700">Impor Word</button>
                    <button type="button" @click="openEditBank(bank)" class="rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-sm font-bold text-slate-700">Edit Bank</button>
                    <button type="button" @click="confirmation = { type: 'bank', item: bank, title: bank.material.title }" class="rounded-xl border border-red-200 bg-white px-4 py-2.5 text-sm font-bold text-red-600">Hapus</button>
                </div>
                <p v-if="!bank.questions.length" class="rounded-2xl border border-dashed border-slate-300 bg-white p-8 text-center text-sm text-slate-500">Belum ada soal pada bank ini.</p>
                <div v-else class="space-y-2">
                    <div v-for="(question, index) in bank.questions" :key="question.id" class="flex flex-col gap-3 rounded-2xl border border-slate-200 bg-white p-4 sm:flex-row sm:items-start">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-xs font-black text-slate-600">{{ index + 1 }}</span>
                        <div class="min-w-0 flex-1"><p class="text-sm font-bold leading-6 text-slate-800">{{ question.prompt }}</p><div class="mt-2 flex flex-wrap gap-2 text-xs"><span class="rounded-full bg-emerald-50 px-2.5 py-1 font-bold text-emerald-700">Jawaban {{ question.correct_option }}</span><span v-if="!question.is_active" class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-500">Nonaktif</span></div></div>
                        <div class="flex gap-2"><button type="button" @click="openEditQuestion(bank, question)" class="rounded-lg border px-3 py-2 text-xs font-bold text-slate-700">Edit</button><button type="button" @click="confirmation = { type: 'question', item: question, title: 'soal ini' }" class="rounded-lg border border-red-200 px-3 py-2 text-xs font-bold text-red-600">Hapus</button></div>
                    </div>
                </div>
            </div>
        </article>
    </section>

    <Modal :show="bankModal" max-width="xl" :closeable="!bankForm.processing" @close="bankModal = false">
        <form class="space-y-5 p-6 sm:p-7" @submit.prevent="saveBank">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-600">Bank soal materi</p><h2 class="mt-1 text-2xl font-black text-slate-900">{{ bankMode === 'edit' ? 'Ubah Bank Soal Materi' : 'Buat Bank Soal Materi' }}</h2><p class="mt-2 text-sm text-slate-500">Satu materi memiliki satu bank soal untuk mencakup seluruh sub-bab dan videonya.</p></div>
            <div class="grid gap-4 sm:grid-cols-2"><div><label class="mb-1.5 block text-sm font-bold">Klasikal</label><select v-model="bankForm.learning_classical_id" @change="setFirstMaterial" required class="w-full rounded-xl border-slate-200"><option v-for="item in classicals" :key="item.id" :value="item.id">{{ item.name }}</option></select><InputError :message="bankForm.errors.learning_classical_id" /></div><div><label class="mb-1.5 block text-sm font-bold">Materi terkait</label><select v-model="bankForm.learning_material_id" required class="w-full rounded-xl border-slate-200"><option v-for="item in selectedMaterials" :key="item.id" :value="item.id">{{ item.title }}</option></select><InputError :message="bankForm.errors.learning_material_id" /></div></div>
            <div class="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end"><button type="button" @click="bankModal = false" class="rounded-xl border px-4 py-2.5 text-sm font-bold">Batal</button><button type="submit" :disabled="bankForm.processing" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">Simpan Bank Soal</button></div>
        </form>
    </Modal>

    <Modal :show="questionModal" max-width="2xl" :closeable="!questionForm.processing" @close="questionModal = false">
        <form class="space-y-5 p-6 sm:p-7" @submit.prevent="saveQuestion">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-600">{{ activeBank?.material?.title }}</p><h2 class="mt-1 text-2xl font-black text-slate-900">{{ questionMode === 'edit' ? 'Ubah Soal' : 'Tambah Soal Pilihan Ganda' }}</h2></div>
            <div><label class="mb-1.5 block text-sm font-bold">Pertanyaan</label><textarea v-model="questionForm.prompt" required rows="3" class="w-full rounded-xl border-slate-200" /><InputError :message="questionForm.errors.prompt" /></div>
            <div class="grid gap-3 sm:grid-cols-2"><div v-for="letter in ['a','b','c','d','e']" :key="letter"><label class="mb-1.5 block text-sm font-bold">Pilihan {{ letter.toUpperCase() }}</label><input v-model="questionForm[`option_${letter}`]" required class="w-full rounded-xl border-slate-200"><InputError :message="questionForm.errors[`option_${letter}`]" /></div></div>
            <div><label class="mb-1.5 block text-sm font-bold">Jawaban benar</label><select v-model="questionForm.correct_option" class="w-full rounded-xl border-slate-200 sm:max-w-xs"><option v-for="letter in ['A','B','C','D','E']" :key="letter" :value="letter">Pilihan {{ letter }}</option></select></div>
            <label class="flex items-center gap-3 rounded-xl bg-slate-50 p-4 text-sm font-bold"><input v-model="questionForm.is_active" type="checkbox" class="rounded border-slate-300 text-emerald-600"> Soal aktif dan dapat dipilih sistem</label>
            <div class="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end"><button type="button" @click="questionModal = false" class="rounded-xl border px-4 py-2.5 text-sm font-bold">Batal</button><button type="submit" :disabled="questionForm.processing" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">Simpan Soal</button></div>
        </form>
    </Modal>

    <Modal :show="importModal" max-width="3xl" :closeable="!importLoading && !importSaving" @close="importModal = false">
        <div class="space-y-5 p-6 sm:p-7">
            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-blue-600">Impor Word</p><h2 class="mt-1 text-2xl font-black text-slate-900">{{ activeBank?.material?.title }}</h2><p class="mt-2 text-sm text-slate-500">Gunakan format blok sederhana: pertanyaan, pilihan A–E, lalu jawaban benar. Tidak menggunakan tabel.</p></div>
            <a :href="route('admin.learning.question-import.template')" class="inline-flex rounded-xl border border-blue-200 bg-blue-50 px-4 py-2.5 text-sm font-bold text-blue-700">Unduh Template Word</a>
            <label class="block rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-6 text-center"><span class="block text-sm font-black text-slate-700">Pilih file .docx</span><span class="mt-1 block text-xs text-slate-500">Maksimal 5 MB. File akan diperiksa sebelum disimpan.</span><input type="file" accept=".docx,application/vnd.openxmlformats-officedocument.wordprocessingml.document" class="mt-4 text-sm" @change="previewImport"></label>
            <p v-if="importLoading" class="rounded-xl bg-blue-50 p-4 text-sm font-bold text-blue-700">Memeriksa dokumen...</p>
            <p v-if="importError" class="rounded-xl bg-red-50 p-4 text-sm font-bold text-red-700">{{ importError }}</p>
            <div v-if="importPreview" class="space-y-4">
                <div class="grid gap-3 sm:grid-cols-2"><div class="rounded-xl bg-emerald-50 p-4"><p class="text-xs font-bold text-emerald-600">SOAL VALID</p><p class="mt-1 text-2xl font-black text-emerald-800">{{ importPreview.summary.valid }}</p></div><div class="rounded-xl bg-red-50 p-4"><p class="text-xs font-bold text-red-600">SOAL BERMASALAH</p><p class="mt-1 text-2xl font-black text-red-800">{{ importPreview.summary.invalid }}</p></div></div>
                <div v-if="importPreview.errors.length" class="rounded-xl border border-red-200 bg-red-50 p-4"><p class="font-black text-red-800">Perlu diperbaiki</p><ul class="mt-2 space-y-1 text-sm text-red-700"><li v-for="error in importPreview.errors" :key="`${error.question}-${error.message}`">Soal {{ error.question }}: {{ error.message }}</li></ul></div>
                <div v-if="importPreview.questions.length" class="max-h-80 space-y-3 overflow-auto rounded-2xl bg-slate-50 p-3"><article v-for="question in importPreview.questions" :key="question.source_question" class="rounded-xl border border-slate-200 bg-white p-4"><div class="flex items-start gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-xs font-black text-emerald-700">{{ question.source_question }}</span><div class="min-w-0 flex-1"><p class="font-bold leading-6 text-slate-800">{{ question.prompt }}</p><div class="mt-3 grid gap-1.5 text-sm text-slate-600 sm:grid-cols-2"><p v-for="letter in ['a','b','c','d','e']" :key="letter"><strong>{{ letter.toUpperCase() }}.</strong> {{ question[`option_${letter}`] }}</p></div><p class="mt-3 text-xs font-black uppercase tracking-wide text-emerald-700">Jawaban {{ question.correct_option }}</p></div></div></article></div>
            </div>
            <div class="flex flex-col-reverse gap-3 border-t pt-5 sm:flex-row sm:justify-end"><button type="button" @click="importModal = false" class="rounded-xl border px-4 py-2.5 text-sm font-bold">Batal</button><button type="button" @click="saveImport" :disabled="!importPreview?.questions?.length || importSaving" class="rounded-xl bg-emerald-600 px-5 py-2.5 text-sm font-bold text-white disabled:opacity-50">{{ importSaving ? 'Mengimpor...' : `Impor ${importPreview?.questions?.length ?? 0} Soal Valid` }}</button></div>
        </div>
    </Modal>

    <ConfirmDialog :show="!!confirmation" :title="confirmation?.type === 'bank' ? 'Hapus bank soal?' : 'Hapus soal?'" :message="confirmation?.type === 'bank' ? `${confirmation?.title} beserta seluruh soalnya akan dihapus.` : 'Soal ini akan dihapus dari bank soal.'" action="Hapus" :processing="deleting" @close="confirmation = null" @confirm="confirmDelete" />
</template>
