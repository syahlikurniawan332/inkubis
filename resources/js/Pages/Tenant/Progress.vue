<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import ProgressLineChart from '@/Components/ProgressLineChart.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({ tenant: Object, indicators: Array, reports: Array, currentPeriod: Object });
const currentReport = computed(() => props.reports.find(report => report.period_type === 'monthly' && report.period_start === props.currentPeriod.start));
const valueFor = indicator => currentReport.value?.values?.find(value => value.indicator_id === indicator.id);
const initialValues = () => props.indicators.map(indicator => ({
    indicator_id: indicator.id,
    target: valueFor(indicator)?.target ?? (indicator.input_type === 'boolean' ? 1 : indicator.input_type === 'percentage' ? 100 : ''),
    actual: valueFor(indicator)?.actual ?? '',
    notes: valueFor(indicator)?.notes ?? '',
}));
const reportForm = useForm({
    period_type: 'monthly',
    period_start: props.currentPeriod.start,
    achievement_summary: currentReport.value?.achievement_summary ?? '',
    obstacles: currentReport.value?.obstacles ?? '',
    next_plan: currentReport.value?.next_plan ?? '',
    values: initialValues(),
});
watch(() => props.reports, () => {
    reportForm.achievement_summary = currentReport.value?.achievement_summary ?? reportForm.achievement_summary;
    reportForm.obstacles = currentReport.value?.obstacles ?? reportForm.obstacles;
    reportForm.next_plan = currentReport.value?.next_plan ?? reportForm.next_plan;
    reportForm.values = initialValues();
}, { deep: true });

const editable = computed(() => !currentReport.value || ['draft', 'revision'].includes(currentReport.value.status));
const evidenceForm = useForm({ file: null });
const fileInput = ref(null);
const submitForm = useForm({});
const save = () => reportForm.post(route('tenant.progress.store'), { preserveScroll: true });
const submitReport = () => currentReport.value && submitForm.post(route('tenant.progress.submit', currentReport.value.id), { preserveScroll: true });
const uploadEvidence = () => {
    if (!currentReport.value || !evidenceForm.file) return;
    evidenceForm.post(route('tenant.progress.evidences.store', currentReport.value.id), {
        preserveScroll: true,
        forceFormData: true,
        onSuccess: () => { evidenceForm.reset(); if (fileInput.value) fileInput.value.value = ''; },
    });
};
const historyPoints = computed(() => [...props.reports].filter(report => report.score !== null).reverse().map(report => ({ label: report.period_start.slice(0, 7), score: report.score })));
const latestChart = computed(() => props.reports.find(report => report.score !== null));
const statusLabel = status => ({ draft: 'Draf', submitted: 'Menunggu validasi', revision: 'Perlu revisi', validated: 'Tervalidasi' }[status] || status);
const statusClass = status => ({ draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision: 'bg-rose-100 text-rose-800', validated: 'bg-emerald-100 text-emerald-800' }[status]);
const formatValue = (value, item) => item.input_type === 'currency' ? new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(value || 0) : `${value ?? '-'}${item.unit ? ` ${item.unit}` : ''}`;
</script>

<template>
    <Head title="Perkembangan Usaha" />
    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <section class="overflow-hidden rounded-[2rem] bg-gradient-to-br from-emerald-950 via-emerald-800 to-teal-600 p-6 text-white shadow-xl sm:p-8">
                    <div class="grid gap-6 lg:grid-cols-[1fr_auto] lg:items-center">
                        <div><p class="text-xs font-black uppercase tracking-[0.22em] text-emerald-200">Monitoring tenant</p><h1 class="mt-2 text-3xl font-black">Laporan perkembangan usaha</h1><p class="mt-3 max-w-2xl text-sm leading-6 text-emerald-100">Catat target, realisasi, kendala, dan rencana tindak lanjut. Grafik akan diperbarui otomatis setelah laporan disimpan.</p></div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-5 py-4 backdrop-blur"><p class="text-xs font-bold text-emerald-100">Periode aktif</p><p class="mt-1 text-xl font-black">{{ currentPeriod.label }}</p><span v-if="currentReport" class="mt-2 inline-flex rounded-full px-3 py-1 text-xs font-black" :class="statusClass(currentReport.status)">{{ statusLabel(currentReport.status) }}</span></div>
                    </div>
                </section>

                <section class="grid gap-6 xl:grid-cols-[1.35fr_.65fr]">
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-700">Tren KPI</p><h2 class="mt-1 text-xl font-black text-slate-900">Perkembangan antarperiode</h2></div><div v-if="latestChart?.score !== null" class="rounded-2xl bg-emerald-50 px-4 py-3 text-right"><p class="text-xs font-bold text-emerald-700">Nilai terakhir</p><p class="text-2xl font-black text-emerald-900">{{ latestChart.score }}</p></div></div>
                        <div class="mt-6"><ProgressLineChart :points="historyPoints" /></div>
                    </div>
                    <div class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                        <p class="text-xs font-black uppercase tracking-[0.18em] text-sky-700">Target vs realisasi</p><h2 class="mt-1 text-xl font-black text-slate-900">Periode terakhir</h2>
                        <div v-if="latestChart" class="mt-5 space-y-5">
                            <div v-for="item in latestChart.values" :key="item.id"><div class="flex items-start justify-between gap-3 text-xs"><span class="font-bold text-slate-700">{{ item.name }}</span><span class="shrink-0 text-slate-500">{{ Math.round(item.score || 0) }}%</span></div><div class="mt-2 h-2.5 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full bg-gradient-to-r from-sky-500 to-emerald-500" :style="{ width: `${Math.min(100, item.score || 0)}%` }" /></div><p class="mt-1 text-[11px] text-slate-400">{{ formatValue(item.actual, item) }} dari {{ formatValue(item.target, item) }}</p></div>
                        </div>
                        <p v-else class="mt-6 text-sm text-slate-500">Simpan laporan pertama untuk melihat perbandingan.</p>
                    </div>
                </section>

                <form @submit.prevent="save" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5 sm:p-7"><div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between"><div><p class="text-xs font-black uppercase tracking-[0.18em] text-violet-700">Laporan {{ currentPeriod.label }}</p><h2 class="mt-1 text-2xl font-black text-slate-900">Target dan realisasi KPI</h2><p class="mt-2 text-sm text-slate-500">Nilai yang sudah divalidasi akan menjadi rekam historis dan tidak berubah ketika indikator diperbarui.</p></div><span class="rounded-full bg-slate-100 px-3 py-1.5 text-xs font-black text-slate-700">{{ indicators.length }} indikator aktif</span></div></div>
                    <div class="grid gap-4 p-5 sm:p-7 lg:grid-cols-2">
                        <article v-for="(indicator, index) in indicators" :key="indicator.id" class="rounded-2xl border border-slate-200 p-5">
                            <div class="flex items-start justify-between gap-3"><div><span class="rounded-full bg-emerald-50 px-2.5 py-1 text-[10px] font-black uppercase tracking-wide text-emerald-700">{{ indicator.category }}</span><h3 class="mt-3 font-black text-slate-900">{{ indicator.name }}</h3><p class="mt-1 text-xs leading-5 text-slate-500">{{ indicator.description }}</p></div><span class="text-xs font-black text-slate-400">{{ indicator.weight }}%</span></div>
                            <div class="mt-4 grid gap-3 sm:grid-cols-2">
                                <div><label :for="`target-${indicator.id}`" class="text-xs font-bold text-slate-600">Target</label><select v-if="indicator.input_type === 'boolean'" :id="`target-${indicator.id}`" v-model="reportForm.values[index].target" :disabled="!editable" class="mt-1 w-full rounded-xl border-slate-200"><option :value="1">Ya/Ada</option></select><input v-else :id="`target-${indicator.id}`" v-model="reportForm.values[index].target" :disabled="!editable" type="number" min="0" step="0.01" class="mt-1 w-full rounded-xl border-slate-200" /></div>
                                <div><label :for="`actual-${indicator.id}`" class="text-xs font-bold text-slate-600">Realisasi</label><select v-if="indicator.input_type === 'boolean'" :id="`actual-${indicator.id}`" v-model="reportForm.values[index].actual" :disabled="!editable" class="mt-1 w-full rounded-xl border-slate-200"><option value="">Pilih</option><option :value="1">Ya/Ada</option><option :value="0">Belum</option></select><input v-else :id="`actual-${indicator.id}`" v-model="reportForm.values[index].actual" :disabled="!editable" type="number" min="0" step="0.01" class="mt-1 w-full rounded-xl border-slate-200" /></div>
                            </div>
                            <div class="mt-3"><label :for="`note-${indicator.id}`" class="text-xs font-bold text-slate-600">Catatan indikator <span class="font-normal text-slate-400">(opsional)</span></label><textarea :id="`note-${indicator.id}`" v-model="reportForm.values[index].notes" :disabled="!editable" rows="2" maxlength="2000" class="mt-1 w-full rounded-xl border-slate-200 text-sm" /></div>
                        </article>
                    </div>
                    <div class="grid gap-4 border-t border-slate-100 bg-slate-50/70 p-5 sm:p-7 lg:grid-cols-3"><div><label class="text-sm font-black text-slate-800">Pencapaian periode ini</label><textarea v-model="reportForm.achievement_summary" :disabled="!editable" rows="5" maxlength="5000" placeholder="Apa yang berhasil dicapai?" class="mt-2 w-full rounded-xl border-slate-200" /></div><div><label class="text-sm font-black text-slate-800">Kendala</label><textarea v-model="reportForm.obstacles" :disabled="!editable" rows="5" maxlength="5000" placeholder="Tuliskan hambatan utama..." class="mt-2 w-full rounded-xl border-slate-200" /></div><div><label class="text-sm font-black text-slate-800">Rencana berikutnya</label><textarea v-model="reportForm.next_plan" :disabled="!editable" rows="5" maxlength="5000" placeholder="Target dan tindak lanjut selanjutnya..." class="mt-2 w-full rounded-xl border-slate-200" /></div></div>
                    <div class="flex flex-col gap-3 border-t border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-7"><InputError :message="reportForm.errors.report || reportForm.errors.values" /><div v-if="editable" class="ml-auto flex flex-col gap-3 sm:flex-row"><button :disabled="reportForm.processing" class="rounded-xl border border-slate-300 bg-white px-5 py-3 text-sm font-black text-slate-700 disabled:opacity-50">{{ reportForm.processing ? 'Menyimpan...' : 'Simpan Draf' }}</button><button v-if="currentReport" type="button" @click="submitReport" :disabled="submitForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white disabled:opacity-50">Ajukan untuk Validasi</button></div><p v-else class="text-sm font-bold text-slate-500">Laporan sudah diajukan dan tidak dapat diubah.</p></div>
                </form>

                <section class="rounded-3xl border border-slate-200 bg-white p-5 shadow-sm sm:p-7">
                    <div><p class="text-xs font-black uppercase tracking-[0.18em] text-amber-700">Bukti pendukung</p><h2 class="mt-1 text-xl font-black text-slate-900">Dokumen laporan periode aktif</h2><p class="mt-1 text-sm text-slate-500">PDF, Word, Excel, JPG, PNG, atau WebP. Maksimal 10 MB per berkas.</p></div>
                    <form v-if="currentReport && editable" @submit.prevent="uploadEvidence" class="mt-5 flex flex-col gap-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4 sm:flex-row sm:items-center"><input ref="fileInput" type="file" accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png,.webp" @change="evidenceForm.file = $event.target.files[0]" class="block w-full text-sm text-slate-600" /><button :disabled="evidenceForm.processing || !evidenceForm.file" class="rounded-xl bg-slate-800 px-5 py-2.5 text-sm font-black text-white disabled:opacity-50">Unggah Bukti</button></form>
                    <p v-else-if="!currentReport" class="mt-5 rounded-xl bg-amber-50 p-4 text-sm text-amber-800">Simpan draf laporan terlebih dahulu sebelum mengunggah bukti.</p>
                    <InputError :message="evidenceForm.errors.file" class="mt-2" />
                    <div v-if="currentReport?.evidences?.length" class="mt-5 divide-y divide-slate-100 rounded-2xl border border-slate-200"><div v-for="evidence in currentReport.evidences" :key="evidence.id" class="flex flex-col gap-2 p-4 sm:flex-row sm:items-center sm:justify-between"><div><p class="font-bold text-slate-800">{{ evidence.name }}</p><p class="text-xs text-slate-500">{{ evidence.size }}</p></div><div class="flex gap-3"><a :href="route('tenant.progress.evidences.file', evidence.id)" target="_blank" class="text-sm font-black text-emerald-700">Buka</a><Link v-if="editable" :href="route('tenant.progress.evidences.destroy', evidence.id)" method="delete" as="button" preserve-scroll class="text-sm font-black text-red-700">Hapus</Link></div></div></div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm"><div class="border-b border-slate-100 p-5 sm:p-7"><h2 class="text-xl font-black text-slate-900">Riwayat laporan</h2><p class="mt-1 text-sm text-slate-500">Rekam laporan dan hasil validasi setiap periode.</p></div><div v-if="reports.length" class="divide-y divide-slate-100"><article v-for="report in reports" :key="report.id" class="grid gap-4 p-5 sm:p-6 lg:grid-cols-[1fr_auto] lg:items-center"><div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ report.period_label }}</h3><span class="rounded-full px-2.5 py-1 text-xs font-black" :class="statusClass(report.status)">{{ statusLabel(report.status) }}</span></div><p class="mt-2 line-clamp-2 text-sm text-slate-600">{{ report.achievement_summary || 'Belum ada ringkasan pencapaian.' }}</p><p v-if="report.validation_notes" class="mt-2 text-xs font-bold text-rose-700">Catatan staf: {{ report.validation_notes }}</p></div><div class="text-left lg:text-right"><p class="text-xs font-bold text-slate-400">Nilai KPI</p><p class="text-2xl font-black text-emerald-700">{{ report.score ?? '-' }}</p></div></article></div><div v-else class="p-10 text-center text-sm text-slate-500">Belum ada laporan perkembangan.</div></section>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
