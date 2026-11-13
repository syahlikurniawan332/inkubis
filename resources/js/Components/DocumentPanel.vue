<script setup>
import { computed, onUnmounted, ref } from 'vue';
import { useForm } from '@inertiajs/vue3';
import Modal from '@/Components/Modal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import { fetchFile, downloadFile } from '@/files';

const props = defineProps({ documents: Array, program: Object, stages: Array, tenants: { type: Array, default: () => [] }, tenant: Object, stage: Object, manager: Boolean });
const search = ref('');
const phase = ref('');
const visible = computed(() => props.documents.filter(doc => doc.title.toLowerCase().includes(search.value.toLowerCase()) && (!phase.value || doc.phase === phase.value)));
const hasDocuments = computed(() => props.documents.length > 0);
const uploadOpen = ref(false);
const form = useForm({ title: '', program_id: props.program?.id, stage_id: props.stage?.id ?? props.program?.tahapan_inkubasi_id ?? '', visibility: props.manager ? (props.tenant ? 'Tenant' : 'Inkubis_Tim') : 'Tenant', tenant_ids: props.tenant ? [props.tenant.id] : [], file: null });
const documentType = ref('');
const lastSuggestedTitle = ref('');
const fileInput = ref(null);
const tenantDocumentTypes = [
    { value: 'proposal', label: 'Proposal / Business Plan', hint: 'Rencana usaha, model bisnis, atau proposal terbaru.' },
    { value: 'legalitas', label: 'Legalitas dan Perizinan', hint: 'NIB, izin usaha, atau dokumen legalitas lainnya.' },
    { value: 'sertifikat', label: 'Sertifikat Produk', hint: 'Halal, PIRT, BPOM, merek, atau sertifikat mutu.' },
    { value: 'katalog', label: 'Katalog Produk', hint: 'Katalog, daftar produk, harga, atau foto produk.' },
    { value: 'keuangan', label: 'Laporan Keuangan / Penjualan', hint: 'Rekap penjualan, arus kas, atau laporan keuangan.' },
    { value: 'tugas', label: 'Tugas / Laporan Inkubasi', hint: 'Tugas mentor, laporan kegiatan, atau progres usaha.' },
    { value: 'lainnya', label: 'Dokumen Usaha Lainnya', hint: 'Dokumen lain yang diminta resmi oleh pengelola.' },
];
const managerDocumentTypes = [
    { value: 'materi', label: 'Materi / Panduan', hint: 'Materi belajar atau panduan untuk tenant.' },
    { value: 'template', label: 'Template Dokumen', hint: 'Format tugas, laporan, atau dokumen kerja.' },
    { value: 'evaluasi', label: 'Hasil Evaluasi', hint: 'Catatan evaluasi atau hasil penilaian tenant.' },
    { value: 'pengumuman', label: 'Pengumuman Program', hint: 'Informasi resmi atau jadwal kegiatan.' },
    { value: 'internal', label: 'Dokumen Internal', hint: 'Dokumen yang hanya digunakan tim pengelola.' },
    { value: 'lainnya', label: 'Dokumen Lainnya', hint: 'Dokumen program di luar kategori tersebut.' },
];
const documentTypeOptions = computed(() => props.manager ? managerDocumentTypes : tenantDocumentTypes);
const selectedDocumentType = computed(() => documentTypeOptions.value.find(item => item.value === documentType.value));
const action = ref(null);
const operation = useForm({});
const preview = ref(null);
const busyFile = ref(null);
const selectedFileInfo = computed(() => {
    if (!form.file) return null;

    const size = form.file.size < 1024 * 1024
        ? `${Math.max(1, Math.round(form.file.size / 1024))} KB`
        : `${(form.file.size / (1024 * 1024)).toFixed(1)} MB`;

    return { name: form.file.name, size };
});
function selectUploadFile(event) {
    form.file = event.target.files?.[0] ?? null;
    form.clearErrors('file');

    if (form.file?.size > 10 * 1024 * 1024) {
        form.setError('file', 'Ukuran berkas melebihi 10 MB. Pilih berkas yang lebih kecil.');
    }
}
function chooseDocumentType() {
    const suggestion = selectedDocumentType.value?.label ?? '';
    if (!form.title || form.title === lastSuggestedTitle.value) form.title = suggestion;
    lastSuggestedTitle.value = suggestion;
}
function clearSelectedFile() {
    form.file = null;
    form.clearErrors('file');
    if (fileInput.value) fileInput.value.value = '';
}
function openUpload() {
    form.clearErrors();
    uploadOpen.value = true;
}
function upload() {
    if (form.processing || form.errors.file) return;
    form.post(route('documents.store'), {
        preserveScroll: true,
        onSuccess: () => {
            uploadOpen.value = false;
            documentType.value = '';
            lastSuggestedTitle.value = '';
            form.reset('title', 'file');
            if (fileInput.value) fileInput.value.value = '';
        },
    });
}
function applyAction() {
    if (!action.value || operation.processing) return;
    const options = { preserveScroll: true, onSuccess: () => { action.value = null; } };
    if (action.value.type === 'delete') operation.delete(route('documents.destroy', action.value.doc.id), options);
    else operation.patch(route('documents.validate', action.value.doc.id), options);
}
async function openFile(doc, inline = false) {
    if (busyFile.value) return;
    busyFile.value = doc.id;
    try {
        if (inline) {
            const url = await fetchFile(route('documents.file', { document: doc.id, preview: 1 }));
            if (url) preview.value = { url, title: doc.title, mime: doc.mime, doc };
        } else await downloadFile(route('documents.file', doc.id), doc.name);
    } finally { busyFile.value = null; }
}
function closePreview() { if (preview.value) URL.revokeObjectURL(preview.value.url); preview.value = null; }
onUnmounted(closePreview);
</script>
<template>
    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
        <div class="border-b border-slate-100 p-5 sm:p-7">
            <div class="flex flex-col gap-5 sm:flex-row sm:items-start sm:justify-between">
                <div class="flex min-w-0 gap-4">
                    <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-2xl bg-emerald-50 text-emerald-700" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="h-6 w-6"><path d="M7 3.75h7.5L19 8.25v12H7z"/><path d="M14 3.75v4.5h5M9.5 12h7M9.5 15.5h7"/></svg>
                    </div>
                    <div class="min-w-0">
                        <div class="flex flex-wrap items-center gap-2">
                            <h2 class="text-xl font-black text-slate-900">Dokumen program</h2>
                            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs font-bold text-slate-600">{{ documents.length }} dokumen</span>
                        </div>
                        <p class="mt-1 text-sm text-slate-500"><span class="font-semibold text-slate-600">Program:</span> {{ program?.nama_program }}<span v-if="stage"> · {{ stage.tahapan_inkubasi }}</span></p>
                        <p v-if="!manager" class="mt-3 max-w-3xl text-sm leading-6 text-slate-600">Simpan dokumen usaha dan tugas inkubasi Anda di satu tempat. Pilih jenis dokumen saat mengunggah agar pengelola lebih mudah memeriksanya.</p>
                    </div>
                </div>
                <button v-if="program && hasDocuments" type="button" @click="openUpload" class="inline-flex shrink-0 items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2">
                    <span class="text-lg leading-none" aria-hidden="true">+</span> Unggah dokumen
                </button>
            </div>
        </div>

        <template v-if="hasDocuments">
            <div class="flex flex-col gap-3 border-b border-slate-100 p-5 sm:flex-row">
                <div class="relative min-w-0 flex-1">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400" aria-hidden="true"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg>
                    <input v-model="search" aria-label="Cari dokumen" placeholder="Cari berdasarkan judul dokumen" class="w-full rounded-xl border-slate-200 py-3 pl-10 pr-4 text-sm" />
                </div>
                <select v-if="!stage" v-model="phase" aria-label="Filter tahap" class="w-full rounded-xl border-slate-200 text-sm sm:w-64"><option value="">Semua tahap</option><option v-for="s in stages" :key="s.id" :value="s.tahapan_inkubasi">{{ s.tahapan_inkubasi }}</option></select>
            </div>
            <div class="overflow-x-auto">
                <table class="block w-full text-left text-sm sm:table">
                    <thead class="hidden bg-slate-50 text-slate-500 sm:table-header-group"><tr><th class="p-4">Dokumen</th><th class="p-4">Tahap</th><th class="p-4">Status</th><th class="p-4 text-right">Tindakan</th></tr></thead>
                    <tbody class="block divide-y divide-slate-100 sm:table-row-group">
                        <tr v-if="!visible.length"><td colspan="4" class="p-8 text-center text-slate-500">Tidak ada dokumen yang cocok dengan pencarian atau filter ini.</td></tr>
                        <tr v-for="doc in visible" :key="doc.id" class="block p-4 sm:table-row sm:p-0">
                            <td class="block py-2 sm:table-cell sm:p-4"><p class="break-words font-semibold text-slate-800">{{ doc.title }}</p><p class="mt-1 text-xs text-slate-500">{{ doc.uploader }} · {{ doc.date }} · {{ doc.size }}</p><p v-if="manager" class="mt-1 text-xs text-slate-500">{{ { Tenant: 'Tenant terpilih', Inkubis_Tim: 'Tim pengelola', Public: 'Semua tenant program ini' }[doc.visibility] }}<span v-if="doc.recipients.length">: {{ doc.recipients.join(', ') }}</span></p></td>
                            <td class="block py-2 sm:table-cell sm:p-4"><span class="text-slate-500 sm:hidden">Tahap: </span>{{ doc.phase }}</td><td class="block py-2 sm:table-cell sm:p-4"><span class="whitespace-nowrap rounded-full px-3 py-1 text-xs" :class="doc.validated ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800'">{{ doc.validated ? 'Divalidasi' : 'Menunggu validasi' }}</span></td>
                            <td class="block py-2 sm:table-cell sm:p-4"><div class="flex flex-wrap gap-3 sm:min-w-[180px] sm:justify-end">
                                <button v-if="doc.canPreview" :disabled="busyFile !== null" @click="openFile(doc, true)" class="font-semibold text-emerald-700 disabled:opacity-50">Pratinjau</button>
                                <button :disabled="busyFile !== null" @click="openFile(doc)" class="font-semibold text-emerald-700 disabled:opacity-50">{{ busyFile === doc.id ? 'Membuka...' : 'Unduh' }}</button>
                                <button v-if="doc.canValidate" @click="operation.clearErrors(); action = { doc, type: 'validate' }" class="font-semibold text-emerald-700">Validasi</button>
                                <button v-if="doc.canDelete" @click="operation.clearErrors(); action = { doc, type: 'delete' }" class="font-semibold text-red-700">Hapus</button>
                            </div></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </template>

        <div v-else class="px-5 py-10 text-center sm:px-8 sm:py-14">
            <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-emerald-50 text-emerald-700" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="h-8 w-8"><path d="M7 3.75h7.5L19 8.25v12H7z"/><path d="M14 3.75v4.5h5M12.75 11.5v5M10.25 14h5"/></svg>
            </div>
            <h3 class="mt-4 text-lg font-black text-slate-900">Belum ada dokumen</h3>
            <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-slate-500">Mulai dengan mengunggah dokumen usaha atau tugas yang diminta pada tahap inkubasi Anda saat ini.</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2 text-xs font-semibold text-slate-500"><span class="rounded-full bg-slate-100 px-3 py-1.5">PDF, Word, Excel, JPG, PNG, WebP</span><span class="rounded-full bg-slate-100 px-3 py-1.5">Maksimal 10 MB</span></div>
            <button v-if="program" type="button" @click="openUpload" class="mt-6 inline-flex items-center justify-center gap-2 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white shadow-sm transition hover:bg-emerald-800 focus:outline-none focus:ring-2 focus:ring-emerald-600 focus:ring-offset-2"><span class="text-lg leading-none" aria-hidden="true">+</span> Unggah dokumen pertama</button>
        </div>
    </section>

    <Modal :show="uploadOpen" max-width="3xl" :closeable="!form.processing" aria-label="Unggah dokumen" @close="uploadOpen = false">
        <form @submit.prevent="upload">
            <div class="flex items-start justify-between gap-4 border-b border-slate-100 p-5 sm:p-6">
                <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Dokumen program</p><h2 class="mt-1 text-xl font-black text-slate-900 sm:text-2xl">Unggah satu dokumen</h2><p class="mt-1 text-sm text-slate-500">Lengkapi tiga langkah berikut. Proses biasanya kurang dari satu menit.</p></div>
                <button type="button" :disabled="form.processing" @click="uploadOpen = false" class="rounded-lg p-2 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700" aria-label="Tutup formulir"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="h-5 w-5"><path d="m6 6 12 12M18 6 6 18"/></svg></button>
            </div>

            <div class="grid gap-6 p-5 sm:grid-cols-[0.85fr_1.35fr] sm:p-6">
                <aside class="rounded-2xl bg-emerald-950 p-5 text-emerald-50">
                    <p class="text-sm font-black">Sebelum mengunggah</p>
                    <ul class="mt-4 space-y-4 text-sm leading-5 text-emerald-100">
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-black">1</span><span>Pilih jenis dokumen agar tujuan berkas mudah dipahami.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-black">2</span><span>Gunakan judul yang menyebut isi atau periode dokumen.</span></li>
                        <li class="flex gap-3"><span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-emerald-800 text-xs font-black">3</span><span>Pastikan berkas tidak lebih dari 10 MB.</span></li>
                    </ul>
                    <div class="mt-5 border-t border-emerald-800 pt-4 text-xs leading-5 text-emerald-200"><strong class="text-white">Jaga privasi.</strong> Jangan unggah KTP, KK, rekening pribadi, atau dokumen pribadi lain kecuali diminta resmi oleh pengelola.</div>
                </aside>

                <div class="space-y-5">
                    <div>
                        <label for="doc-type" class="block text-sm font-bold text-slate-800"><span class="mr-2 text-emerald-700">1.</span>Jenis dokumen</label>
                        <select id="doc-type" v-model="documentType" required autofocus @change="chooseDocumentType" class="mt-2 w-full rounded-xl border-slate-200"><option value="" disabled>Pilih jenis dokumen</option><option v-for="option in documentTypeOptions" :key="option.value" :value="option.value">{{ option.label }}</option></select>
                        <p v-if="selectedDocumentType" class="mt-2 text-xs leading-5 text-slate-500">{{ selectedDocumentType.hint }}</p>
                    </div>

                    <div>
                        <label for="doc-title" class="block text-sm font-bold text-slate-800"><span class="mr-2 text-emerald-700">2.</span>Judul dan tahap</label>
                        <input id="doc-title" v-model="form.title" required maxlength="255" placeholder="Contoh: Laporan penjualan Oktober 2026" class="mt-2 w-full rounded-xl border-slate-200" />
                        <p class="mt-1 text-xs text-slate-500">Judul dapat diubah agar lebih spesifik.</p>
                        <InputError :message="form.errors.title" />
                        <select id="doc-stage" v-model="form.stage_id" required :disabled="!!stage" aria-label="Tahap inkubasi" class="mt-3 w-full rounded-xl border-slate-200 disabled:bg-slate-100"><option value="" disabled>Pilih tahap inkubasi</option><option v-for="s in stages" :key="s.id" :value="s.id">{{ s.tahapan_inkubasi }}</option></select>
                        <InputError :message="form.errors.stage_id" />
                    </div>

                    <template v-if="manager">
                        <div><label for="doc-access" class="block text-sm font-bold text-slate-800">Dapat dilihat oleh</label><select id="doc-access" v-model="form.visibility" class="mt-2 w-full rounded-xl border-slate-200"><option value="Inkubis_Tim">Tim pengelola</option><option value="Tenant">Tenant terpilih</option><option value="Public">Semua tenant program ini</option></select><InputError :message="form.errors.visibility" /></div>
                        <fieldset v-if="form.visibility === 'Tenant'" class="max-h-48 overflow-y-auto rounded-xl border p-3"><legend class="text-sm font-semibold">Tenant penerima</legend><label v-for="t in tenants" :key="t.id" class="flex gap-2 py-1 text-sm"><input type="checkbox" :value="t.id" v-model="form.tenant_ids" />{{ t.nama_tenant }}</label><p v-if="!tenants.length" class="text-sm text-slate-500">Belum ada tenant di program ini.</p><InputError :message="form.errors.tenant_ids" /></fieldset>
                    </template>

                    <div>
                        <label for="doc-file" class="block text-sm font-bold text-slate-800"><span class="mr-2 text-emerald-700">3.</span>Pilih berkas</label>
                        <div class="relative mt-2 rounded-2xl border-2 border-dashed p-5 text-center transition focus-within:border-emerald-600 focus-within:ring-2 focus-within:ring-emerald-100" :class="form.errors.file ? 'border-red-300 bg-red-50' : selectedFileInfo ? 'border-emerald-300 bg-emerald-50/70' : 'border-slate-300 bg-slate-50 hover:border-emerald-400'">
                            <input id="doc-file" ref="fileInput" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp" aria-describedby="doc-file-help" @change="selectUploadFile" class="absolute inset-0 h-full w-full cursor-pointer opacity-0" />
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" class="mx-auto h-8 w-8" :class="selectedFileInfo ? 'text-emerald-700' : 'text-slate-400'" aria-hidden="true"><path d="M12 16V4m0 0L8 8m4-4 4 4M5 14v5h14v-5"/></svg>
                            <p class="mt-2 text-sm font-bold text-slate-800">{{ selectedFileInfo ? 'Klik untuk mengganti berkas' : 'Klik untuk memilih berkas' }}</p>
                            <p class="mt-1 text-xs text-slate-500">atau seret dan letakkan berkas di area ini</p>
                        </div>
                        <p id="doc-file-help" class="mt-2 text-xs leading-5 text-slate-500"><strong>Format:</strong> PDF, DOC/DOCX, XLS/XLSX, JPG/JPEG, PNG, atau WebP · <strong>Maksimal 10 MB</strong></p>
                        <div v-if="selectedFileInfo" class="mt-3 flex items-start justify-between gap-3 rounded-xl border border-emerald-100 bg-emerald-50 px-3 py-2.5" aria-live="polite"><div class="min-w-0"><p class="break-all text-xs font-bold text-emerald-900">{{ selectedFileInfo.name }}</p><p class="mt-0.5 text-xs text-emerald-700">{{ selectedFileInfo.size }} · siap diunggah</p></div><button type="button" @click="clearSelectedFile" class="relative z-10 shrink-0 text-xs font-bold text-red-700 hover:underline">Hapus</button></div>
                        <InputError :message="form.errors.file" />
                        <InputError :message="form.errors.storage" />
                    </div>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-end sm:px-6">
                <button type="button" :disabled="form.processing" @click="uploadOpen = false" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-bold text-slate-700 hover:bg-slate-50">Batal</button>
                <button :disabled="form.processing || !!form.errors.file" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white shadow-sm transition hover:bg-emerald-800 disabled:cursor-not-allowed disabled:opacity-50">{{ form.processing ? 'Sedang mengunggah...' : 'Unggah dokumen' }}</button>
            </div>
        </form>
    </Modal>
    <ConfirmDialog :show="!!action" :title="action?.type === 'delete' ? 'Hapus dokumen?' : 'Validasi dokumen?'" :message="action?.type === 'delete' ? `Dokumen ${action.doc.title} akan dihapus dari penyimpanan.` : `Pastikan dokumen ${action?.doc.title} sudah diperiksa. Setelah divalidasi, tenant tidak dapat menghapusnya.`" :action="action?.type === 'delete' ? 'Hapus Dokumen' : 'Validasi Dokumen'" :processing="operation.processing" @close="action = null" @confirm="applyAction" />
    <Modal :show="!!preview" max-width="2xl" :aria-label="preview?.title" @close="closePreview"><div class="p-4"><div class="flex justify-between gap-4 mb-3"><h2 class="font-bold">{{ preview?.title }}</h2><button @click="closePreview" aria-label="Tutup pratinjau">Tutup</button></div><template v-if="preview"><img v-if="preview.mime?.startsWith('image/')" :src="preview.url" :alt="preview.title" class="max-h-[70vh] w-full object-contain" /><template v-else><object :data="preview.url" type="application/pdf" class="w-full h-[65vh]"><p class="p-5 text-sm text-slate-600">Browser ini tidak mendukung tampilan PDF langsung.</p></object><p class="text-xs text-slate-500 mt-3">Jika PDF tidak tampil, gunakan tombol unduh.</p></template><button @click="openFile(preview.doc)" :disabled="busyFile !== null" class="mt-3 rounded-xl bg-emerald-700 px-4 py-2 text-white text-sm font-semibold">Unduh Dokumen</button></template></div></Modal>
</template>
