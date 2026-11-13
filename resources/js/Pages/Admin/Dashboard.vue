<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm, usePage } from '@inertiajs/vue3';
import { computed, ref } from 'vue';
import { downloadFile } from '@/files';
const props = defineProps({ totals: Object, recentApplicants: Array, programs: Array });
const page = usePage();
const isSuperAdmin = computed(() => page.props.auth.user?.role === 'super_admin');
const search = ref('');
const filter = ref('');
const selectedId = ref(null);
const selected = computed(() => props.recentApplicants.find(item => item.id === selectedId.value));
const confirmation = ref(false);
const downloading = ref(false);
const decision = useForm({ status: '', rejection_reason: '' });
const labels = { pending: 'Menunggu pemeriksaan', accepted: 'Diterima', rejected: 'Ditolak' };
const records = computed(() => props.recentApplicants.filter(item => (!filter.value || item.status === filter.value) && `${item.nama_tenant} ${item.user?.name} ${item.inkubis?.nama_program}`.toLowerCase().includes(search.value.toLowerCase())));
const stats = computed(() => [{label:'Total Tenant', value:props.totals.tenants}, {label:'Total Pendaftaran', value:props.totals.registrations}, {label:'Total Program', value:props.totals.programs}, {label:'Pendaftaran Dibuka', value:props.totals.openRegistrations}]);
function decide(status) { decision.clearErrors(); decision.status = status; decision.rejection_reason = ''; confirmation.value = true; }
function submitDecision() {
    if (decision.processing) return;
    decision.patch(route('admin.registration.decide', selected.value.id), {
        preserveScroll: true,
        onSuccess: () => { confirmation.value = false; selectedId.value = null; },
    });
}
async function download() {
    if (downloading.value) return;
    downloading.value = true;
    try { await downloadFile(route('registration.file', selected.value.id), `pendaftaran-${selected.value.id}.${selected.value.dokumen_pendukungan.split('.').pop()}`); }
    finally { downloading.value = false; }
}
</script>
<template>
    <Head :title="isSuperAdmin ? 'Dashboard Super Admin' : 'Dashboard Admin'" />
    <AuthenticatedLayout><div class="py-6 px-4 sm:px-6 lg:px-8 max-w-7xl mx-auto space-y-6">
        <div class="bg-gradient-to-r from-teal-600 to-emerald-600 rounded-3xl p-6 sm:p-9 text-white flex flex-wrap justify-between gap-4"><div><p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-100">{{ isSuperAdmin ? 'Kontrol sistem' : 'Operasional program' }}</p><h1 class="mt-1 text-2xl font-bold">{{ isSuperAdmin ? 'Dashboard Super Admin' : 'Dashboard Admin' }}</h1><p class="mt-2 text-teal-50">Periksa pendaftaran, kelola program, dan pantau perkembangan tenant.</p></div><div class="flex flex-wrap items-center gap-3"><Link v-if="isSuperAdmin" :href="route('admin.kelola-user')" class="self-center rounded-xl border border-white/40 px-5 py-3 text-sm font-bold text-white">Kelola Pengguna</Link><Link :href="route('admin.monitoring.index')" class="self-center rounded-xl border border-white/40 px-5 py-3 text-sm font-bold text-white">Monitoring Tenant</Link><Link :href="route('admin.kelola-program')" class="self-center bg-white text-teal-800 font-bold px-5 py-3 rounded-xl text-sm">Kelola Program</Link></div></div>
        <div class="grid grid-cols-2 lg:grid-cols-4 gap-4"><div v-for="stat in stats" :key="stat.label" class="bg-white border border-slate-100 rounded-2xl p-5"><p class="text-xs text-slate-500">{{ stat.label }}</p><p class="text-3xl font-bold text-slate-800 mt-2">{{ stat.value }}</p></div></div>
        <section class="bg-white border rounded-3xl overflow-hidden">
            <div class="p-5 sm:p-6 border-b"><h2 class="font-bold text-xl text-slate-800">Pendaftaran</h2><p class="text-sm text-slate-500 mt-1">Buka rincian untuk memeriksa dokumen dan memutuskan pendaftaran.</p><div class="flex flex-wrap gap-3 mt-4"><input v-model="search" aria-label="Cari pendaftaran" placeholder="Cari usaha, pemilik, atau program" class="flex-1 min-w-0 rounded-xl border-slate-200 text-sm" /><select v-model="filter" aria-label="Filter status pendaftaran" class="max-w-full rounded-xl border-slate-200 text-sm"><option value="">Semua status</option><option v-for="(label, status) in labels" :value="status" :key="status">{{ label }}</option></select></div></div>
            <div class="overflow-x-auto"><table class="block sm:table w-full text-sm text-left"><thead class="hidden sm:table-header-group bg-slate-50 text-slate-500"><tr><th class="p-4">Usaha / Pemilik</th><th class="p-4">Program</th><th class="p-4">Nilai akhir</th><th class="p-4">Status</th><th class="p-4">Tindakan</th></tr></thead><tbody class="block sm:table-row-group divide-y divide-slate-100">
                <tr v-if="!records.length"><td colspan="5" class="p-6 text-slate-500">Belum ada pendaftaran yang sesuai.</td></tr>
                <tr v-for="item in records" :key="item.id" class="block sm:table-row p-4 sm:p-0"><td class="block sm:table-cell py-2 sm:p-4"><p class="font-bold text-slate-800">{{ item.nama_tenant }}</p><p class="text-xs text-slate-500">{{ item.user?.name }}</p></td><td class="block sm:table-cell py-2 sm:p-4">{{ item.inkubis?.nama_program }}</td><td class="block sm:table-cell py-2 sm:p-4"><strong :class="item.selection?.final_score == null ? 'text-slate-300' : 'text-indigo-700'">{{ item.selection?.final_score == null ? '—' : item.selection.final_score }}</strong><p v-if="item.selection?.criteria_count" class="text-xs text-slate-400">{{ item.selection.submitted_count }}/{{ item.selection.assigned_count }} penilai</p></td><td class="block sm:table-cell py-2 sm:p-4"><span class="text-xs rounded-full px-3 py-1 whitespace-nowrap" :class="item.status === 'accepted' ? 'bg-emerald-50 text-emerald-800' : item.status === 'rejected' ? 'bg-red-50 text-red-800' : 'bg-amber-50 text-amber-800'">{{ labels[item.status] }}</span></td><td class="block sm:table-cell py-2 sm:p-4"><button @click="decision.clearErrors(); selectedId = item.id" class="font-bold text-emerald-700 whitespace-nowrap">Lihat Rincian</button></td></tr>
            </tbody></table></div>
        </section>
    </div></AuthenticatedLayout>
    <Modal :show="!!selected" aria-label="Rincian pendaftaran" @close="selectedId = null"><div v-if="selected" class="p-6 space-y-4">
        <div class="flex justify-between gap-3"><h2 class="text-xl font-bold">{{ selected.nama_tenant }}</h2><button @click="selectedId = null" aria-label="Tutup rincian">Tutup</button></div>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm"><div><dt class="text-slate-500">Pemilik</dt><dd>{{ selected.user?.name }}</dd></div><div><dt class="text-slate-500">Program</dt><dd>{{ selected.inkubis?.nama_program }}</dd></div><div><dt class="text-slate-500">Kategori</dt><dd>{{ selected.jenis_produk }}</dd></div><div><dt class="text-slate-500">Email bisnis</dt><dd class="break-all">{{ selected.email || 'Belum tersedia' }}</dd></div><div><dt class="text-slate-500">WhatsApp</dt><dd>{{ selected.no_hp || 'Belum tersedia' }}</dd></div><div><dt class="text-slate-500">Status</dt><dd>{{ labels[selected.status] }}</dd></div></dl>
        <p class="text-sm whitespace-pre-wrap text-slate-700">{{ selected.deskripsi }}</p>
        <p v-if="!selected.jadwal_pendaftaran_id" class="text-xs text-slate-500">Data lama: jadwal pendaftaran belum tercatat.</p>
        <div class="rounded-2xl border border-indigo-100 bg-indigo-50 p-4"><div class="flex items-center justify-between gap-4"><div><p class="font-bold text-indigo-950">Hasil penilaian sistem</p><p v-if="selected.selection?.criteria_count" class="text-xs text-indigo-700">{{ selected.selection.submitted_count }}/{{ selected.selection.assigned_count }} penilai selesai</p><p v-else class="text-xs text-indigo-700">Program ini belum menggunakan rubrik penilaian.</p></div><strong class="text-3xl text-indigo-900">{{ selected.selection?.final_score == null ? '—' : selected.selection.final_score }}</strong></div><Link :href="route('admin.selection.index', selected.inkubis_program_id)" class="mt-3 inline-flex text-sm font-black text-indigo-700">Buka rubrik dan rincian seleksi →</Link></div>
        <button @click="download" :disabled="downloading" class="rounded-xl border border-emerald-200 px-4 py-2 text-emerald-800 font-semibold text-sm">{{ downloading ? 'Membuka...' : 'Unduh Dokumen Pendaftaran' }}</button>
        <p v-if="selected.rejection_reason" class="text-sm text-red-800">Alasan penolakan: {{ selected.rejection_reason }}</p>
        <div v-if="selected.status === 'pending'" class="flex justify-end flex-wrap gap-3 border-t pt-4"><p v-if="selected.selection?.criteria_count && !selected.selection.complete" class="w-full text-sm font-bold text-amber-700">Selesaikan seluruh penilaian sebelum membuat keputusan.</p><button @click="decide('rejected')" :disabled="selected.selection?.criteria_count && !selected.selection.complete" class="rounded-xl border border-red-200 text-red-700 px-4 py-2 font-bold text-sm disabled:opacity-40">Tolak Pendaftar</button><button @click="decide('accepted')" :disabled="selected.selection?.criteria_count && !selected.selection.complete" class="rounded-xl bg-emerald-700 text-white px-4 py-2 font-bold text-sm disabled:opacity-40">Terima Pendaftar</button></div>
    </div></Modal>
    <ConfirmDialog :show="confirmation" :title="decision.status === 'accepted' ? 'Terima pendaftar?' : 'Tolak pendaftar?'" :message="decision.status === 'accepted' ? 'Data usaha akan menjadi profil tenant pada program ini. Akun peserta langsung mendapat akses tenant.' : 'Pendaftar akan melihat keputusan dan alasan penolakan.'" :action="decision.status === 'accepted' ? 'Terima Pendaftar' : 'Tolak Pendaftar'" :processing="decision.processing" @close="confirmation = false" @confirm="submitDecision">
        <div v-if="decision.status === 'rejected'"><label for="rejection-reason" class="block text-sm font-semibold mb-1">Alasan penolakan</label><textarea id="rejection-reason" v-model="decision.rejection_reason" maxlength="1000" rows="3" required class="w-full rounded-xl border-slate-200" /><InputError :message="decision.errors.rejection_reason" /></div><InputError :message="decision.errors.decision || decision.errors.status" />
    </ConfirmDialog>
</template>
