<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    program: Object,
    tenant: Object,
    tenants: Array,
    stages: Array,
    documents: Array,
    profileCompleteness: Object,
    profileOptions: Object,
    mentoringNotes: Array,
    progressReports: Array,
});
const page = usePage();
const form = useForm({ nama_tenant: props.tenant.nama_tenant, jenis_produk: props.tenant.jenis_produk });
const noteOpen = ref(false);
const editingNote = ref(null);
const deleteNote = ref(null);
const noteForm = useForm({ activity_date: '', topic: '', notes: '', follow_up_date: '', status: 'completed' });
const validatingReport = ref(null);
const validationForm = useForm({ status: 'validated', notes: '' });

const today = () => {
    const date = new Date();
    date.setMinutes(date.getMinutes() - date.getTimezoneOffset());
    return date.toISOString().slice(0, 10);
};
const openCreateNote = () => {
    editingNote.value = null;
    noteForm.reset();
    noteForm.clearErrors();
    noteForm.activity_date = today();
    noteForm.status = 'completed';
    noteOpen.value = true;
};
const openEditNote = note => {
    editingNote.value = note;
    noteForm.clearErrors();
    noteForm.activity_date = note.activity_date?.slice(0, 10) || today();
    noteForm.topic = note.topic;
    noteForm.notes = note.notes;
    noteForm.follow_up_date = note.follow_up_date?.slice(0, 10) || '';
    noteForm.status = note.status;
    noteOpen.value = true;
};
const saveNote = () => {
    const options = { preserveScroll: true, onSuccess: () => { noteOpen.value = false; editingNote.value = null; noteForm.reset(); } };
    if (editingNote.value) {
        noteForm.patch(route('staff.mentoring-notes.update', { program: props.program.id, tenant: props.tenant.id, note: editingNote.value.id }), options);
    } else {
        noteForm.post(route('staff.mentoring-notes.store', { program: props.program.id, tenant: props.tenant.id }), options);
    }
};
const destroyNote = () => {
    if (!deleteNote.value || noteForm.processing) return;
    noteForm.delete(route('staff.mentoring-notes.destroy', { program: props.program.id, tenant: props.tenant.id, note: deleteNote.value.id }), {
        preserveScroll: true,
        onSuccess: () => { deleteNote.value = null; },
    });
};
const canManageNote = note => note.staff_id === page.props.auth.user?.id;
const openValidation = report => { validatingReport.value = report; validationForm.reset(); validationForm.status = 'validated'; validationForm.notes = ''; };
const submitValidation = () => validationForm.patch(route('staff.progress-reports.validate', { program: props.program.id, tenant: props.tenant.id, report: validatingReport.value.id }), { preserveScroll: true, onSuccess: () => { validatingReport.value = null; validationForm.reset(); } });
const progressStatus = status => ({ draft: 'Draf tenant', submitted: 'Menunggu validasi', revision: 'Perlu revisi', validated: 'Tervalidasi' }[status] || status);
const progressStatusClass = status => ({ draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision: 'bg-rose-100 text-rose-800', validated: 'bg-emerald-100 text-emerald-800' }[status]);
const optionLabel = (options, value) => options?.find(option => option.value === value)?.label || value || 'Belum diisi';
const listLabels = (options, values) => {
    if (!values?.length) return 'Belum diisi';
    return values.map(value => optionLabel(options, value)).join(', ');
};
const profileFacts = computed(() => [
    { label: 'Merek usaha', value: props.tenant.brand_name },
    { label: 'Tahun mulai', value: props.tenant.business_started_year },
    { label: 'WhatsApp', value: props.tenant.phone },
    { label: 'Email bisnis', value: props.tenant.email },
    { label: 'Wilayah', value: [props.tenant.district, props.tenant.city, props.tenant.province].filter(Boolean).join(', ') },
    { label: 'Alamat lengkap', value: props.tenant.address },
]);
</script>

<template>
    <Head :title="tenant.nama_tenant" />
    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <Link :href="route('staff.program', program.id)" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-900">← {{ program.nama_program }}</Link>

                <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-800 to-teal-600 text-white shadow-xl">
                    <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_auto] lg:items-end">
                        <div><p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-200">Profil tenant binaan</p><h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ tenant.nama_tenant }}</h1><p class="mt-2 text-sm text-emerald-100">{{ tenant.user?.name }} · {{ tenant.jenis_produk }} · {{ program.nama_program }}</p></div>
                        <div class="min-w-48 rounded-2xl border border-white/15 bg-white/10 p-4 backdrop-blur-sm">
                            <div class="flex items-end justify-between gap-3"><div><p class="text-xs font-bold uppercase text-emerald-100">Kelengkapan profil</p><p class="mt-1 text-3xl font-black">{{ profileCompleteness.score }}%</p></div><span class="rounded-full px-2.5 py-1 text-xs font-black" :class="profileCompleteness.complete ? 'bg-emerald-200 text-emerald-900' : 'bg-amber-200 text-amber-900'">{{ profileCompleteness.complete ? 'Lengkap' : `${profileCompleteness.missingCount} tersisa` }}</span></div>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-white/15"><div class="h-full rounded-full bg-emerald-300" :style="{ width: `${profileCompleteness.score}%` }"></div></div>
                        </div>
                    </div>
                </section>

                <div class="grid gap-6 lg:grid-cols-[0.75fr_1.25fr]">
                    <aside class="space-y-6">
                        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <div class="flex items-center justify-between"><h2 class="text-lg font-black text-slate-900">Checklist profil</h2><span class="text-sm font-black text-amber-700">{{ profileCompleteness.missingCount }} tersisa</span></div>
                            <div class="mt-5 space-y-3">
                                <div v-for="section in profileCompleteness.sections" :key="section.key" class="rounded-2xl border p-4" :class="section.complete ? 'border-emerald-100 bg-emerald-50/60' : 'border-slate-200'">
                                    <div class="flex items-center gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-sm font-black" :class="section.complete ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-100 text-slate-500'">{{ section.complete ? '✓' : '·' }}</span><div class="min-w-0"><p class="font-black text-slate-800">{{ section.label }}</p><p class="text-xs text-slate-500">{{ section.completed }}/{{ section.total }} lengkap</p></div></div>
                                    <p v-if="section.missing.length" class="mt-3 text-xs leading-5 text-slate-500">{{ section.missing.join(', ') }}</p>
                                </div>
                            </div>
                        </section>
                    </aside>

                    <div class="space-y-6">
                        <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-6">
                            <div><p class="text-xs font-black uppercase tracking-[0.16em] text-sky-700">Data tenant</p><h2 class="mt-1 text-xl font-black text-slate-900">Identitas dan kondisi usaha</h2></div>
                            <div class="mt-5 grid gap-3 sm:grid-cols-2">
                                <div v-for="fact in profileFacts" :key="fact.label" class="rounded-xl bg-slate-50 p-4"><p class="text-xs font-bold text-slate-500">{{ fact.label }}</p><p class="mt-1 break-words text-sm font-semibold text-slate-800">{{ fact.value || 'Belum diisi' }}</p></div>
                            </div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div class="rounded-xl border border-slate-200 p-4"><p class="text-xs font-bold text-slate-500">Produk utama</p><p class="mt-1 text-sm font-semibold text-slate-800">{{ tenant.product_name || 'Belum diisi' }}</p><p class="mt-2 text-xs leading-5 text-slate-500">{{ tenant.competitive_advantage || tenant.deskripsi || 'Keunggulan produk belum dijelaskan.' }}</p></div>
                                <div class="rounded-xl border border-slate-200 p-4"><p class="text-xs font-bold text-slate-500">Pasar dan omzet</p><p class="mt-1 text-sm font-semibold text-slate-800">{{ tenant.target_market || 'Target pasar belum diisi' }}</p><p class="mt-2 text-xs leading-5 text-slate-500">{{ optionLabel(profileOptions.revenueRanges, tenant.monthly_revenue_range) }} · {{ listLabels(profileOptions.marketingChannels, tenant.marketing_channels) }}</p></div>
                                <div class="rounded-xl border border-slate-200 p-4"><p class="text-xs font-bold text-slate-500">Legalitas</p><p class="mt-1 text-sm font-semibold text-slate-800">{{ optionLabel(profileOptions.legalStatuses, tenant.legal_status) }}</p><p class="mt-2 text-xs text-slate-500">NIB: {{ tenant.nib || 'Belum tersedia' }} · {{ listLabels(profileOptions.certifications, tenant.certifications) }}</p></div>
                                <div class="rounded-xl border border-slate-200 p-4"><p class="text-xs font-bold text-slate-500">Kebutuhan inkubasi</p><p class="mt-1 text-sm leading-6 text-slate-800">{{ listLabels(profileOptions.incubationNeeds, tenant.incubation_needs) }}</p></div>
                            </div>

                            <form @submit.prevent="form.patch(route('staff.tenant.update', { program: program.id, tenant: tenant.id }), { preserveScroll: true })" class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4">
                                <p class="text-sm font-black text-slate-800">Klasifikasi internal</p><p class="mt-1 text-xs text-slate-500">Staf hanya dapat memperbaiki nama usaha dan klaster. Data profil lainnya tetap diisi oleh tenant.</p>
                                <div class="mt-4 grid gap-4 sm:grid-cols-2"><div><label for="business-name" class="block text-xs font-bold text-slate-600">Nama usaha</label><input id="business-name" v-model="form.nama_tenant" required maxlength="255" class="mt-1 w-full rounded-xl border-slate-200 text-sm" /><InputError :message="form.errors.nama_tenant" /></div><div><label for="product-type" class="block text-xs font-bold text-slate-600">Klaster industri</label><select id="product-type" v-model="form.jenis_produk" required class="mt-1 w-full rounded-xl border-slate-200 text-sm"><option v-for="type in profileOptions.businessClusters" :key="type">{{ type }}</option></select><InputError :message="form.errors.jenis_produk" /></div></div>
                                <button :disabled="form.processing" class="mt-4 rounded-xl bg-slate-800 px-4 py-2.5 text-sm font-black text-white disabled:opacity-50">{{ form.processing ? 'Menyimpan...' : 'Simpan klasifikasi' }}</button>
                            </form>
                        </section>
                    </div>
                </div>

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div><p class="text-xs font-black uppercase tracking-[0.16em] text-violet-700">Riwayat pembinaan</p><h2 class="mt-1 text-xl font-black text-slate-900">Catatan pendampingan</h2><p class="mt-1 text-sm text-slate-500">Dokumentasikan konsultasi, hasil pembahasan, dan tindak lanjut tenant.</p></div>
                        <button type="button" @click="openCreateNote" class="inline-flex items-center justify-center gap-2 rounded-xl bg-violet-700 px-5 py-3 text-sm font-black text-white hover:bg-violet-800"><span class="text-lg">+</span> Tambah catatan</button>
                    </div>
                    <div v-if="mentoringNotes.length" class="divide-y divide-slate-100">
                        <article v-for="note in mentoringNotes" :key="note.id" class="p-5 sm:p-6">
                            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div class="min-w-0"><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ note.topic }}</h3><span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="note.status === 'completed' ? 'bg-emerald-50 text-emerald-700' : 'bg-amber-50 text-amber-700'">{{ note.status === 'completed' ? 'Selesai' : 'Perlu tindak lanjut' }}</span></div><p class="mt-1 text-xs text-slate-500">{{ new Date(note.activity_date).toLocaleDateString('id-ID', { dateStyle: 'long' }) }} · {{ note.staff?.name }}</p></div><div v-if="canManageNote(note)" class="flex gap-2"><button type="button" @click="openEditNote(note)" class="rounded-lg px-3 py-2 text-xs font-black text-violet-700 hover:bg-violet-50">Ubah</button><button type="button" @click="deleteNote = note" class="rounded-lg px-3 py-2 text-xs font-black text-red-700 hover:bg-red-50">Hapus</button></div></div>
                            <p class="mt-4 whitespace-pre-wrap text-sm leading-6 text-slate-700">{{ note.notes }}</p>
                            <p v-if="note.follow_up_date" class="mt-3 inline-flex rounded-lg bg-sky-50 px-3 py-2 text-xs font-bold text-sky-800">Tindak lanjut: {{ new Date(note.follow_up_date).toLocaleDateString('id-ID', { dateStyle: 'long' }) }}</p>
                        </article>
                    </div>
                    <div v-else class="p-10 text-center"><div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-violet-50 text-2xl text-violet-700">✎</div><h3 class="mt-4 font-black text-slate-900">Belum ada catatan</h3><p class="mt-1 text-sm text-slate-500">Tambahkan hasil sesi pendampingan pertama dengan tenant ini.</p></div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5 sm:p-6"><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Monitoring KPI</p><h2 class="mt-1 text-xl font-black text-slate-900">Laporan perkembangan tenant</h2><p class="mt-1 text-sm text-slate-500">Periksa target, realisasi, bukti, dan narasi sebelum memvalidasi laporan.</p></div>
                    <div v-if="progressReports.length" class="divide-y divide-slate-100">
                        <article v-for="report in progressReports" :key="report.id" class="p-5 sm:p-6">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"><div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ report.period_label }}</h3><span class="rounded-full px-2.5 py-1 text-xs font-black" :class="progressStatusClass(report.status)">{{ progressStatus(report.status) }}</span></div><p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">{{ report.achievement_summary || 'Tenant belum menuliskan ringkasan pencapaian.' }}</p><p v-if="report.obstacles" class="mt-2 text-sm text-amber-800"><strong>Kendala:</strong> {{ report.obstacles }}</p><p v-if="report.next_plan" class="mt-1 text-sm text-sky-800"><strong>Rencana:</strong> {{ report.next_plan }}</p></div><div class="flex items-center gap-4"><div class="text-right"><p class="text-xs font-bold text-slate-400">Nilai KPI</p><p class="text-3xl font-black text-emerald-700">{{ report.score ?? '-' }}</p></div><button v-if="report.status === 'submitted'" @click="openValidation(report)" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-black text-white">Periksa</button></div></div>
                            <div class="mt-5 grid gap-3 md:grid-cols-2 xl:grid-cols-3"><div v-for="value in report.values" :key="value.id" class="rounded-xl border border-slate-200 p-4"><div class="flex items-start justify-between gap-3"><p class="text-sm font-black text-slate-800">{{ value.name }}</p><span class="text-sm font-black text-emerald-700">{{ Math.round(value.score || 0) }}%</span></div><p class="mt-2 text-xs text-slate-500">Target {{ value.target ?? '-' }} {{ value.unit }} · Realisasi {{ value.actual ?? '-' }} {{ value.unit }}</p></div></div>
                            <div v-if="report.evidences.length" class="mt-4 flex flex-wrap gap-2"><a v-for="evidence in report.evidences" :key="evidence.id" :href="route('tenant.progress.evidences.file', evidence.id)" target="_blank" class="rounded-lg bg-slate-100 px-3 py-2 text-xs font-black text-slate-700 hover:bg-slate-200">↗ {{ evidence.name }}</a></div>
                            <p v-if="report.validation_notes" class="mt-4 rounded-xl bg-rose-50 p-3 text-sm text-rose-800"><strong>Catatan validasi:</strong> {{ report.validation_notes }}</p>
                        </article>
                    </div>
                    <div v-else class="p-10 text-center"><p class="font-black text-slate-800">Belum ada laporan perkembangan</p><p class="mt-1 text-sm text-slate-500">Laporan akan muncul setelah tenant menyimpan periode pertama.</p></div>
                </section>

                <DocumentPanel :documents="documents" :program="program" :stages="stages" :tenant="tenant" :tenants="tenants" manager />
            </div>
        </main>

        <Modal :show="noteOpen" max-width="2xl" :closeable="!noteForm.processing" @close="noteOpen = false">
            <form @submit.prevent="saveNote">
                <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-black uppercase tracking-[0.16em] text-violet-700">Pendampingan tenant</p><h2 class="mt-1 text-xl font-black text-slate-900">{{ editingNote ? 'Ubah catatan' : 'Tambah catatan baru' }}</h2><p class="mt-1 text-sm text-slate-500">{{ tenant.nama_tenant }}</p></div>
                <div class="space-y-5 p-6">
                    <div class="grid gap-4 sm:grid-cols-2"><div><label for="activity-date" class="block text-sm font-bold text-slate-700">Tanggal kegiatan</label><input id="activity-date" v-model="noteForm.activity_date" type="date" required :max="today()" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="noteForm.errors.activity_date" /></div><div><label for="note-status" class="block text-sm font-bold text-slate-700">Status</label><select id="note-status" v-model="noteForm.status" class="mt-2 w-full rounded-xl border-slate-200"><option value="completed">Selesai</option><option value="planned">Perlu tindak lanjut</option></select><InputError :message="noteForm.errors.status" /></div></div>
                    <div><label for="note-topic" class="block text-sm font-bold text-slate-700">Topik pendampingan</label><input id="note-topic" v-model="noteForm.topic" required maxlength="255" placeholder="Contoh: Evaluasi kemasan dan harga jual" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="noteForm.errors.topic" /></div>
                    <div><label for="note-content" class="block text-sm font-bold text-slate-700">Hasil pembahasan</label><textarea id="note-content" v-model="noteForm.notes" required maxlength="5000" rows="5" placeholder="Tuliskan kondisi, arahan yang diberikan, dan kesepakatan dengan tenant..." class="mt-2 w-full rounded-xl border-slate-200"></textarea><InputError :message="noteForm.errors.notes" /></div>
                    <div><label for="follow-up-date" class="block text-sm font-bold text-slate-700">Tanggal tindak lanjut <span class="font-normal text-slate-400">(opsional)</span></label><input id="follow-up-date" v-model="noteForm.follow_up_date" type="date" :min="noteForm.activity_date" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="noteForm.errors.follow_up_date" /></div>
                </div>
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end"><button type="button" :disabled="noteForm.processing" @click="noteOpen = false" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-slate-700">Batal</button><button :disabled="noteForm.processing" class="rounded-xl bg-violet-700 px-5 py-2.5 text-sm font-black text-white hover:bg-violet-800 disabled:opacity-50">{{ noteForm.processing ? 'Menyimpan...' : 'Simpan catatan' }}</button></div>
            </form>
        </Modal>

        <ConfirmDialog :show="!!deleteNote" title="Hapus catatan pendampingan?" :message="`Catatan ${deleteNote?.topic || ''} akan dihapus permanen.`" action="Hapus Catatan" :processing="noteForm.processing" @close="deleteNote = null" @confirm="destroyNote"><InputError :message="noteForm.errors.note" /></ConfirmDialog>
        <Modal :show="!!validatingReport" max-width="2xl" :closeable="!validationForm.processing" @close="validatingReport = null"><form @submit.prevent="submitValidation"><div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Validasi laporan</p><h2 class="mt-1 text-xl font-black text-slate-900">{{ validatingReport?.period_label }}</h2></div><div class="space-y-5 p-6"><div><label class="text-sm font-bold text-slate-700">Keputusan</label><select v-model="validationForm.status" class="mt-2 w-full rounded-xl border-slate-200"><option value="validated">Validasi laporan</option><option value="revision">Kembalikan untuk revisi</option></select></div><div><label class="text-sm font-bold text-slate-700">Catatan kepada tenant</label><textarea v-model="validationForm.notes" :required="validationForm.status === 'revision'" rows="5" maxlength="3000" placeholder="Jelaskan koreksi atau tindak lanjut yang diperlukan..." class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="validationForm.errors.notes || validationForm.errors.report" /></div></div><div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4"><button type="button" @click="validatingReport = null" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold">Batal</button><button :disabled="validationForm.processing" class="rounded-xl bg-emerald-700 px-5 py-2.5 text-sm font-black text-white disabled:opacity-50">Simpan Validasi</button></div></form></Modal>
    </AuthenticatedLayout>
</template>
