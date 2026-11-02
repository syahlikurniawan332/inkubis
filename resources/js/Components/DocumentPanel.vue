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
const uploadOpen = ref(false);
const form = useForm({ title: '', program_id: props.program?.id, stage_id: props.stage?.id ?? props.program?.tahapan_inkubasi_id ?? '', visibility: props.manager ? (props.tenant ? 'Tenant' : 'Inkubis_Tim') : 'Tenant', tenant_ids: props.tenant ? [props.tenant.id] : [], file: null });
const action = ref(null);
const operation = useForm({});
const preview = ref(null);
const busyFile = ref(null);
function upload() {
    if (form.processing) return;
    form.post(route('documents.store'), { preserveScroll: true, onSuccess: () => { uploadOpen.value = false; form.reset('title', 'file'); } });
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
    <section class="rounded-3xl bg-white border border-slate-200 overflow-hidden">
        <div class="p-5 sm:p-6 border-b flex flex-wrap justify-between items-center gap-4">
            <div><h2 class="text-xl font-bold text-slate-800">Dokumen</h2><p class="text-sm text-slate-500 mt-1">{{ program?.nama_program }}<span v-if="stage"> · {{ stage.tahapan_inkubasi }}</span></p></div>
            <button v-if="program" @click="form.clearErrors(); uploadOpen = true" class="rounded-xl bg-emerald-700 text-white font-bold text-sm px-5 py-3">Unggah Dokumen</button>
        </div>
        <div class="p-5 flex flex-wrap gap-3">
            <input v-model="search" aria-label="Cari dokumen" placeholder="Cari judul dokumen" class="rounded-xl border-slate-200 text-sm flex-1 min-w-0" />
            <select v-if="!stage" v-model="phase" aria-label="Filter tahap" class="rounded-xl border-slate-200 text-sm max-w-full"><option value="">Semua tahap</option><option v-for="s in stages" :key="s.id" :value="s.tahapan_inkubasi">{{ s.tahapan_inkubasi }}</option></select>
        </div>
        <div class="overflow-x-auto">
            <table class="block sm:table w-full text-left text-sm">
                <thead class="hidden sm:table-header-group bg-slate-50 text-slate-500"><tr><th class="p-4">Dokumen</th><th class="p-4">Tahap</th><th class="p-4">Status</th><th class="p-4 text-right">Tindakan</th></tr></thead>
                <tbody class="block sm:table-row-group divide-y divide-slate-100">
                    <tr v-if="!visible.length"><td colspan="4" class="p-6 text-slate-500">Belum ada dokumen yang sesuai.</td></tr>
                    <tr v-for="doc in visible" :key="doc.id" class="block sm:table-row p-4 sm:p-0">
                        <td class="block sm:table-cell py-2 sm:p-4"><p class="font-semibold text-slate-800 break-words">{{ doc.title }}</p><p class="text-xs text-slate-500 mt-1">{{ doc.uploader }} · {{ doc.date }} · {{ doc.size }}</p><p v-if="manager" class="text-xs text-slate-500 mt-1">{{ { Tenant: 'Tenant terpilih', Inkubis_Tim: 'Tim pengelola', Public: 'Semua tenant program ini' }[doc.visibility] }}<span v-if="doc.recipients.length">: {{ doc.recipients.join(', ') }}</span></p></td>
                        <td class="block sm:table-cell py-2 sm:p-4"><span class="sm:hidden text-slate-500">Tahap: </span>{{ doc.phase }}</td><td class="block sm:table-cell py-2 sm:p-4"><span class="text-xs rounded-full px-3 py-1 whitespace-nowrap" :class="doc.validated ? 'bg-emerald-50 text-emerald-800' : 'bg-amber-50 text-amber-800'">{{ doc.validated ? 'Divalidasi' : 'Belum divalidasi' }}</span></td>
                        <td class="block sm:table-cell py-2 sm:p-4"><div class="flex flex-wrap sm:justify-end gap-3 sm:min-w-[180px]">
                            <button v-if="doc.canPreview" :disabled="busyFile !== null" @click="openFile(doc, true)" class="text-emerald-700 font-semibold disabled:opacity-50">Pratinjau</button>
                            <button :disabled="busyFile !== null" @click="openFile(doc)" class="text-emerald-700 font-semibold disabled:opacity-50">{{ busyFile === doc.id ? 'Membuka...' : 'Unduh' }}</button>
                            <button v-if="doc.canValidate" @click="operation.clearErrors(); action = { doc, type: 'validate' }" class="text-emerald-700 font-semibold">Validasi</button>
                            <button v-if="doc.canDelete" @click="operation.clearErrors(); action = { doc, type: 'delete' }" class="text-red-700 font-semibold">Hapus</button>
                        </div></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </section>
    <Modal :show="uploadOpen" :closeable="!form.processing" aria-label="Unggah dokumen" @close="uploadOpen = false">
        <form @submit.prevent="upload" class="p-6 space-y-4">
            <h2 class="font-bold text-xl text-slate-800">Unggah Dokumen</h2>
            <div><label for="doc-title" class="block text-sm font-semibold mb-1">Judul</label><input id="doc-title" autofocus v-model="form.title" required maxlength="255" class="w-full rounded-xl border-slate-200" /><InputError :message="form.errors.title" /></div>
            <div><label for="doc-stage" class="block text-sm font-semibold mb-1">Tahap</label><select id="doc-stage" v-model="form.stage_id" required :disabled="!!stage" class="w-full rounded-xl border-slate-200"><option value="" disabled>Pilih tahap</option><option v-for="s in stages" :key="s.id" :value="s.id">{{ s.tahapan_inkubasi }}</option></select><InputError :message="form.errors.stage_id" /></div>
            <template v-if="manager">
                <div><label for="doc-access" class="block text-sm font-semibold mb-1">Dapat dilihat oleh</label><select id="doc-access" v-model="form.visibility" class="w-full rounded-xl border-slate-200"><option value="Inkubis_Tim">Tim pengelola</option><option value="Tenant">Tenant terpilih</option><option value="Public">Semua tenant program ini</option></select><InputError :message="form.errors.visibility" /></div>
                <fieldset v-if="form.visibility === 'Tenant'" class="max-h-48 overflow-y-auto rounded-xl border p-3"><legend class="text-sm font-semibold">Tenant penerima</legend><label v-for="t in tenants" :key="t.id" class="flex gap-2 py-1 text-sm"><input type="checkbox" :value="t.id" v-model="form.tenant_ids" />{{ t.nama_tenant }}</label><p v-if="!tenants.length" class="text-sm text-slate-500">Belum ada tenant di program ini.</p><InputError :message="form.errors.tenant_ids" /></fieldset>
            </template>
            <div><label for="doc-file" class="block text-sm font-semibold mb-1">Berkas</label><input id="doc-file" type="file" required accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp" @change="form.file = $event.target.files[0]" class="block w-full text-sm" /><p class="text-xs text-slate-500 mt-1">PDF, Word, Excel, JPG, PNG, atau WebP. Maksimal 10 MB.</p><InputError :message="form.errors.file" /></div>
            <div class="flex justify-end gap-3"><button type="button" :disabled="form.processing" @click="uploadOpen = false" class="rounded-xl border px-4 py-2">Batal</button><button :disabled="form.processing" class="rounded-xl bg-emerald-700 px-4 py-2 text-white disabled:opacity-50">{{ form.processing ? 'Mengunggah...' : 'Unggah Dokumen' }}</button></div>
        </form>
    </Modal>
    <ConfirmDialog :show="!!action" :title="action?.type === 'delete' ? 'Hapus dokumen?' : 'Validasi dokumen?'" :message="action?.type === 'delete' ? `Dokumen ${action.doc.title} akan dihapus dari penyimpanan.` : `Pastikan dokumen ${action?.doc.title} sudah diperiksa. Setelah divalidasi, tenant tidak dapat menghapusnya.`" :action="action?.type === 'delete' ? 'Hapus Dokumen' : 'Validasi Dokumen'" :processing="operation.processing" @close="action = null" @confirm="applyAction" />
    <Modal :show="!!preview" max-width="2xl" :aria-label="preview?.title" @close="closePreview"><div class="p-4"><div class="flex justify-between gap-4 mb-3"><h2 class="font-bold">{{ preview?.title }}</h2><button @click="closePreview" aria-label="Tutup pratinjau">Tutup</button></div><template v-if="preview"><img v-if="preview.mime?.startsWith('image/')" :src="preview.url" :alt="preview.title" class="max-h-[70vh] w-full object-contain" /><template v-else><object :data="preview.url" type="application/pdf" class="w-full h-[65vh]"><p class="p-5 text-sm text-slate-600">Browser ini tidak mendukung tampilan PDF langsung.</p></object><p class="text-xs text-slate-500 mt-3">Jika PDF tidak tampil, gunakan tombol unduh.</p></template><button @click="openFile(preview.doc)" :disabled="busyFile !== null" class="mt-3 rounded-xl bg-emerald-700 px-4 py-2 text-white text-sm font-semibold">Unduh Dokumen</button></template></div></Modal>
</template>
