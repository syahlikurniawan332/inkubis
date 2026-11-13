<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, router, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ program: Object, criteria: Array, staff: Array, registrations: Array });
const search = ref('');
const selectedId = ref(null);
const criterionModal = ref(false);
const editingCriterion = ref(null);
const decisionModal = ref(false);
const selected = computed(() => props.registrations.find(item => item.id === selectedId.value));
const totalWeight = computed(() => props.criteria.filter(item => item.active).reduce((total, item) => total + Number(item.weight), 0));
const filtered = computed(() => props.registrations.filter(item => `${item.business_name} ${item.owner} ${item.business_type}`.toLowerCase().includes(search.value.toLowerCase())));

const criterionForm = useForm({ name: '', description: '', weight: '', sort_order: 0, active: true });
const assignmentForm = useForm({ assessor_ids: [] });
const decisionForm = useForm({ status: '', rejection_reason: '' });

const stateLabels = {
    rubric_missing: 'Rubrik belum dibuat', rubric_incomplete: 'Bobot belum 100%', assessor_missing: 'Penilai belum ditunjuk', in_progress: 'Sedang dinilai', ready: 'Siap diputuskan',
};
const statusLabels = { pending: 'Menunggu', accepted: 'Diterima', rejected: 'Ditolak' };

function openCriterion(item = null) {
    editingCriterion.value = item;
    criterionForm.clearErrors();
    criterionForm.defaults(item ? { name: item.name, description: item.description || '', weight: item.weight, sort_order: item.sort_order, active: item.active } : { name: '', description: '', weight: '', sort_order: props.criteria.length, active: true });
    criterionForm.reset();
    criterionModal.value = true;
}
function saveCriterion() {
    const options = { preserveScroll: true, onSuccess: () => { criterionModal.value = false; editingCriterion.value = null; } };
    if (editingCriterion.value) criterionForm.patch(route('admin.selection.criteria.update', { program: props.program.id, criterion: editingCriterion.value.id }), options);
    else criterionForm.post(route('admin.selection.criteria.store', props.program.id), options);
}
function deleteCriterion(item) {
    if (!window.confirm(`Hapus indikator “${item.name}”?`)) return;
    router.delete(route('admin.selection.criteria.destroy', { program: props.program.id, criterion: item.id }), { preserveScroll: true });
}
function openRegistration(item) {
    selectedId.value = item.id;
    assignmentForm.clearErrors();
    assignmentForm.assessor_ids = item.selection.assessors.map(assessor => assessor.id);
}
function saveAssessors() {
    assignmentForm.patch(route('admin.selection.assessors.update', { program: props.program.id, registration: selected.value.id }), { preserveScroll: true });
}
function askDecision(status) {
    decisionForm.clearErrors();
    decisionForm.status = status;
    decisionForm.rejection_reason = '';
    decisionModal.value = true;
}
function submitDecision() {
    decisionForm.patch(route('admin.registration.decide', selected.value.id), { preserveScroll: true, onSuccess: () => { decisionModal.value = false; selectedId.value = null; } });
}
</script>

<template>
    <Head :title="`Seleksi - ${program.name}`" />
    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <Link :href="route('admin.kelola-program')" class="inline-flex text-sm font-black text-emerald-700">← Kembali ke program</Link>
                <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-indigo-950 via-indigo-800 to-violet-600 p-6 text-white shadow-xl sm:p-8">
                    <div class="flex flex-col gap-5 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[.2em] text-indigo-200">Seleksi calon tenant</p><h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ program.name }}</h1><p class="mt-2 max-w-2xl text-sm leading-6 text-indigo-100">Susun rubrik, tugaskan penilai, lalu tinjau nilai akhir sebelum membuat keputusan.</p></div><div class="rounded-2xl border border-white/20 bg-white/10 px-5 py-4"><p class="text-xs text-indigo-100">Total bobot aktif</p><p class="text-3xl font-black">{{ totalWeight }}%</p></div></div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <header class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6"><div><p class="text-xs font-black uppercase tracking-[.16em] text-violet-700">Rubrik program</p><h2 class="mt-1 text-xl font-black text-slate-900">Indikator penilaian</h2><p class="mt-1 text-sm text-slate-500">Skor tiap indikator 0–100. Bobot indikator aktif harus berjumlah 100%.</p></div><button type="button" @click="openCriterion()" class="rounded-xl bg-violet-700 px-4 py-2.5 text-sm font-black text-white">+ Tambah indikator</button></header>
                    <div v-if="criteria.length" class="divide-y divide-slate-100">
                        <article v-for="item in criteria" :key="item.id" class="grid gap-3 p-5 sm:grid-cols-[1fr_auto] sm:items-center sm:p-6">
                            <div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ item.name }}</h3><span class="rounded-full bg-violet-50 px-2.5 py-1 text-xs font-black text-violet-700">{{ item.weight }}%</span><span v-if="!item.active" class="rounded-full bg-slate-100 px-2 py-1 text-xs text-slate-500">Nonaktif</span><span v-if="item.locked" class="text-xs text-slate-400">Terkunci karena sudah digunakan</span></div><p v-if="item.description" class="mt-1 text-sm text-slate-500">{{ item.description }}</p></div>
                            <div class="flex gap-3"><button type="button" :disabled="item.locked" @click="openCriterion(item)" class="text-sm font-black text-indigo-700 disabled:text-slate-300">Ubah</button><button type="button" :disabled="item.locked" @click="deleteCriterion(item)" class="text-sm font-black text-red-600 disabled:text-slate-300">Hapus</button></div>
                        </article>
                    </div>
                    <div v-else class="p-10 text-center"><p class="font-black text-slate-800">Belum ada indikator</p><p class="mt-1 text-sm text-slate-500">Tambahkan indikator resmi setelah disepakati pengelola program.</p></div>
                    <div class="border-t p-4 text-sm font-bold" :class="totalWeight === 100 ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800'">{{ totalWeight === 100 ? 'Rubrik siap digunakan.' : `Rubrik belum siap: bobot aktif saat ini ${totalWeight}% dan harus tepat 100%.` }}</div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <header class="border-b border-slate-100 p-5 sm:p-6"><div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[.16em] text-emerald-700">Hasil seleksi</p><h2 class="mt-1 text-xl font-black text-slate-900">Pendaftar program</h2></div><input v-model="search" type="search" placeholder="Cari usaha atau pemilik" class="w-full rounded-xl border-slate-200 text-sm sm:w-80" /></div></header>
                    <div class="divide-y divide-slate-100">
                        <article v-for="item in filtered" :key="item.id" class="grid gap-4 p-5 sm:grid-cols-[1fr_auto] sm:items-center sm:p-6">
                            <div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ item.business_name }}</h3><span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="item.status === 'accepted' ? 'bg-emerald-50 text-emerald-700' : item.status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700'">{{ statusLabels[item.status] }}</span></div><p class="mt-1 text-sm text-slate-500">{{ item.owner }} · {{ item.business_type }}</p><div class="mt-3 flex flex-wrap gap-2 text-xs"><span class="rounded-full bg-slate-100 px-2.5 py-1 font-bold text-slate-600">{{ stateLabels[item.selection.status] }}</span><span class="rounded-full bg-indigo-50 px-2.5 py-1 font-bold text-indigo-700">{{ item.selection.submitted_count }}/{{ item.selection.assigned_count }} penilai selesai</span></div></div>
                            <div class="flex items-center gap-4"><div class="text-right"><p class="text-xs text-slate-500">Nilai akhir</p><p class="text-2xl font-black" :class="item.selection.final_score === null ? 'text-slate-300' : 'text-indigo-800'">{{ item.selection.final_score === null ? '—' : item.selection.final_score }}</p></div><button type="button" @click="openRegistration(item)" class="rounded-xl border border-indigo-200 px-4 py-2.5 text-sm font-black text-indigo-700">Tinjau</button></div>
                        </article>
                        <p v-if="!filtered.length" class="p-10 text-center text-sm text-slate-500">Belum ada pendaftar yang sesuai.</p>
                    </div>
                </section>
            </div>
        </main>
    </AuthenticatedLayout>

    <Modal :show="criterionModal" @close="criterionModal = false"><form class="space-y-5 p-6" @submit.prevent="saveCriterion"><div><p class="text-xs font-black uppercase tracking-[.16em] text-violet-700">Rubrik</p><h2 class="mt-1 text-xl font-black">{{ editingCriterion ? 'Ubah indikator' : 'Tambah indikator' }}</h2></div><div><label class="text-sm font-bold">Nama indikator</label><input v-model="criterionForm.name" class="mt-1 w-full rounded-xl border-slate-200" required /><InputError :message="criterionForm.errors.name" /></div><div><label class="text-sm font-bold">Petunjuk penilaian</label><textarea v-model="criterionForm.description" rows="3" class="mt-1 w-full rounded-xl border-slate-200" /><InputError :message="criterionForm.errors.description" /></div><div class="grid grid-cols-2 gap-4"><div><label class="text-sm font-bold">Bobot (%)</label><input v-model="criterionForm.weight" type="number" min="0.01" max="100" step="0.01" class="mt-1 w-full rounded-xl border-slate-200" required /><InputError :message="criterionForm.errors.weight" /></div><div><label class="text-sm font-bold">Urutan</label><input v-model="criterionForm.sort_order" type="number" min="0" class="mt-1 w-full rounded-xl border-slate-200" /></div></div><label class="flex items-center gap-2 text-sm font-bold"><input v-model="criterionForm.active" type="checkbox" class="rounded border-slate-300 text-violet-700" /> Indikator aktif</label><InputError :message="criterionForm.errors.criterion" /><div class="flex justify-end gap-3"><button type="button" @click="criterionModal = false" class="rounded-xl border px-4 py-2 text-sm font-bold">Batal</button><button :disabled="criterionForm.processing" class="rounded-xl bg-violet-700 px-4 py-2 text-sm font-black text-white">{{ criterionForm.processing ? 'Menyimpan...' : 'Simpan indikator' }}</button></div></form></Modal>

    <Modal :show="!!selected" @close="selectedId = null"><div v-if="selected" class="max-h-[85vh] space-y-6 overflow-y-auto p-6"><div class="flex items-start justify-between gap-3"><div><p class="text-xs font-black uppercase tracking-[.16em] text-indigo-700">Rincian seleksi</p><h2 class="mt-1 text-xl font-black">{{ selected.business_name }}</h2><p class="text-sm text-slate-500">{{ selected.owner }} · {{ selected.business_type }}</p></div><button @click="selectedId = null" class="text-sm font-bold">Tutup</button></div>
        <section class="rounded-2xl border border-slate-200 p-4"><div class="flex items-center justify-between"><div><h3 class="font-black">Penugasan penilai</h3><p class="text-xs text-slate-500">Pilih staf program yang menjadi tim penilai pendaftar ini.</p></div><span class="text-sm font-black text-indigo-700">{{ selected.selection.submitted_count }}/{{ selected.selection.assigned_count }} selesai</span></div><div v-if="staff.length" class="mt-4 grid gap-2 sm:grid-cols-2"><label v-for="person in staff" :key="person.id" class="flex items-center gap-3 rounded-xl border border-slate-200 p-3"><input v-model="assignmentForm.assessor_ids" type="checkbox" :value="person.id" class="rounded text-indigo-700" /><span class="min-w-0"><span class="block truncate text-sm font-bold">{{ person.name }}</span><span class="block truncate text-xs text-slate-500">{{ person.email }}</span></span></label></div><p v-else class="mt-4 text-sm text-amber-700">Belum ada staf yang ditugaskan ke program.</p><InputError :message="assignmentForm.errors.assessor_ids" /><button v-if="selected.status === 'pending'" @click="saveAssessors" :disabled="assignmentForm.processing" class="mt-4 rounded-xl bg-indigo-700 px-4 py-2 text-sm font-black text-white">Simpan penugasan</button></section>
        <section class="rounded-2xl bg-slate-50 p-4"><div class="flex items-end justify-between gap-4"><div><h3 class="font-black">Nilai akhir sistem</h3><p class="text-xs text-slate-500">Rata-rata nilai berbobot dari seluruh penilai yang mengirim.</p></div><p class="text-4xl font-black text-indigo-800">{{ selected.selection.final_score === null ? '—' : selected.selection.final_score }}</p></div><div v-if="selected.selection.assessments.length" class="mt-4 divide-y divide-slate-200"><div v-for="row in selected.selection.assessments" :key="row.id" class="flex justify-between gap-3 py-3 text-sm"><div><p class="font-bold">{{ row.assessor }}</p><p class="text-xs text-slate-500">{{ row.submitted_at }}<span v-if="row.notes"> · {{ row.notes }}</span></p></div><strong>{{ row.score }}</strong></div></div><p v-else class="mt-3 text-sm text-slate-500">Belum ada penilaian yang dikirim.</p></section>
        <div v-if="selected.status === 'pending'" class="flex flex-wrap justify-end gap-3 border-t pt-4"><p v-if="selected.selection.criteria_count && !selected.selection.complete" class="mr-auto text-sm font-bold text-amber-700">Keputusan aktif setelah semua penilai selesai.</p><button @click="askDecision('rejected')" :disabled="selected.selection.criteria_count > 0 && !selected.selection.complete" class="rounded-xl border border-red-200 px-4 py-2 text-sm font-black text-red-700 disabled:opacity-40">Tolak</button><button @click="askDecision('accepted')" :disabled="selected.selection.criteria_count > 0 && !selected.selection.complete" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-black text-white disabled:opacity-40">Terima sebagai tenant</button></div>
    </div></Modal>

    <ConfirmDialog :show="decisionModal" :title="decisionForm.status === 'accepted' ? 'Terima pendaftar?' : 'Tolak pendaftar?'" :message="decisionForm.status === 'accepted' ? `Nilai akhir ${selected?.selection.final_score}. Akun peserta akan diaktifkan sebagai tenant.` : `Nilai akhir ${selected?.selection.final_score}. Simpan alasan keputusan untuk peserta.`" :action="decisionForm.status === 'accepted' ? 'Terima Pendaftar' : 'Tolak Pendaftar'" :processing="decisionForm.processing" @close="decisionModal = false" @confirm="submitDecision"><div v-if="decisionForm.status === 'rejected'"><label class="text-sm font-bold">Alasan penolakan</label><textarea v-model="decisionForm.rejection_reason" rows="3" class="mt-1 w-full rounded-xl border-slate-200" /><InputError :message="decisionForm.errors.rejection_reason" /></div><InputError :message="decisionForm.errors.decision" /></ConfirmDialog>
</template>
