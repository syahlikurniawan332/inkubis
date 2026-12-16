<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import LineChart from '@/Components/LineChart.vue';
import { Head, router, useForm } from '@inertiajs/vue3';
import { computed, ref, Teleport } from 'vue';

const props = defineProps({
    periods: { type: Array, default: () => [] },
    programs: { type: Array, default: () => [] },
    reports: { type: Array, default: () => [] },
    totals: { type: Object, default: () => ({}) },
    chartSeries: { type: Array, default: () => [] },
    transitionTenants: { type: Array, default: () => [] },
    transitionTotals: { type: Object, default: () => ({ incubation: 0, scheduled: 0, postIncubation: 0 }) },
});

const activeTab = ref('transitions');
const showPeriodForm = ref(false);
const editingPeriod = ref(null);
const periodPreset = ref('quarterly');
const reviewing = ref(null);
const scheduling = ref(null);
const selectedChartTenant = ref(props.chartSeries[0]?.tenantId ?? null);
const tabs = [
    { key: 'transitions', label: '1. Fase Tenant' },
    { key: 'periods', label: '2. Jadwal Laporan' },
    { key: 'reports', label: '3. Pemeriksaan' },
    { key: 'charts', label: '4. Grafik' },
];
const statusLabel = { draft: 'Draf', submitted: 'Menunggu pemeriksaan', revision_required: 'Perlu diperbaiki', verified: 'Terverifikasi' };
const statusClass = { draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision_required: 'bg-rose-100 text-rose-800', verified: 'bg-emerald-100 text-emerald-800' };

const periodForm = useForm({
    programId: '',
    name: '',
    startsOn: '',
    endsOn: '',
    dueOn: '',
    frequency: 'quarterly',
    customIntervalMonths: 2,
    submissionGraceDays: 10,
});
const reviewForm = useForm({ status: 'verified', reviewNotes: '' });
const transitionForm = useForm({ effectiveOn: '', notes: '' });
const selectedSeries = computed(() => props.chartSeries.find(item => item.tenantId === selectedChartTenant.value) ?? props.chartSeries[0] ?? null);
const selectedChartValues = computed(() => selectedSeries.value?.values ?? []);
const chartLabels = computed(() => selectedChartValues.value.map(item => item.period));
const productionUnit = computed(() => selectedChartValues.value.find(item => item.unit)?.unit ?? 'unit');
const revenueSeries = computed(() => [{ label: 'Omzet', color: '#059669', values: selectedChartValues.value.map(item => item.revenue) }]);
const operationalSeries = computed(() => [
    { label: 'Diproduksi', color: '#0ea5e9', values: selectedChartValues.value.map(item => item.production) },
    { label: 'Terjual', color: '#f59e0b', values: selectedChartValues.value.map(item => item.sold) },
]);
const employeeSeries = computed(() => [{ label: 'Tenaga kerja', color: '#8b5cf6', values: selectedChartValues.value.map(item => item.employees) }]);
const schedulePreview = computed(() => {
    if (editingPeriod.value || !periodForm.startsOn || !periodForm.endsOn) return null;

    const months = periodPreset.value === 'custom'
        ? Number(periodForm.customIntervalMonths || 0)
        : { monthly: 1, quarterly: 3, semester: 6, annual: 12 }[periodPreset.value];
    if (!months) return null;

    const frequencyLabel = {
        monthly: 'Bulanan',
        quarterly: 'Triwulan',
        semester: 'Semester',
        annual: 'Tahunan',
        custom: `Setiap ${months} bulan`,
    }[periodPreset.value];
    const scheduleEnd = new Date(`${periodForm.endsOn}T00:00:00`);
    let cursor = new Date(`${periodForm.startsOn}T00:00:00`);
    const items = [];

    while (cursor <= scheduleEnd && items.length < 24) {
        const nextStart = addMonthsNoOverflow(cursor, months);
        const periodEnd = new Date(Math.min(nextStart.getTime() - 86400000, scheduleEnd.getTime()));
        const dueOn = new Date(periodEnd);
        dueOn.setDate(dueOn.getDate() + Number(periodForm.submissionGraceDays || 0));
        items.push({
            number: items.length + 1,
            startsOn: toLocalDate(cursor),
            endsOn: toLocalDate(periodEnd),
            dueOn: toLocalDate(dueOn),
        });
        cursor = new Date(periodEnd);
        cursor.setDate(cursor.getDate() + 1);
    }

    return { frequencyLabel, months, items };
});

function savePeriod() {
    const options = {
        preserveScroll: true,
        onSuccess: closePeriodForm,
    };

    if (editingPeriod.value) {
        periodForm.patch(route('admin.post-incubation.periods.update', editingPeriod.value.id), options);
        return;
    }

    periodForm.post(route('admin.post-incubation.periods.store'), options);
}
function localDate() {
    const now = new Date();
    return new Date(now.getTime() - (now.getTimezoneOffset() * 60000)).toISOString().slice(0, 10);
}
function toLocalDate(date) {
    return new Date(date.getTime() - (date.getTimezoneOffset() * 60000)).toISOString().slice(0, 10);
}
function addMonthsNoOverflow(date, months) {
    const result = new Date(date);
    const day = result.getDate();
    result.setDate(1);
    result.setMonth(result.getMonth() + months);
    const lastDay = new Date(result.getFullYear(), result.getMonth() + 1, 0).getDate();
    result.setDate(Math.min(day, lastDay));
    return result;
}
function dateLabel(value) {
    if (!value) return '-';
    return new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short', year: 'numeric' }).format(new Date(`${value}T00:00:00`));
}
function openPeriodForm(period = null) {
    editingPeriod.value = period;
    periodForm.clearErrors();

    if (period) {
        periodPreset.value = 'custom';
        periodForm.programId = period.programId;
        periodForm.name = period.name;
        periodForm.startsOn = period.startsOn;
        periodForm.endsOn = period.endsOn;
        periodForm.dueOn = period.dueOn;
    } else {
        periodForm.reset();
        periodPreset.value = 'quarterly';
        periodForm.frequency = 'quarterly';
        periodForm.customIntervalMonths = 2;
        periodForm.submissionGraceDays = 10;
        periodForm.startsOn = localDate();
        applyPeriodPreset();
    }

    showPeriodForm.value = true;
}
function closePeriodForm() {
    showPeriodForm.value = false;
    editingPeriod.value = null;
    periodPreset.value = 'quarterly';
    periodForm.reset();
    periodForm.clearErrors();
}
function applyPeriodPreset() {
    if (!periodForm.startsOn || editingPeriod.value) return;

    periodForm.frequency = periodPreset.value;
    const startsOn = new Date(`${periodForm.startsOn}T00:00:00`);
    const scheduleEnd = new Date(startsOn);
    scheduleEnd.setFullYear(scheduleEnd.getFullYear() + 2);
    scheduleEnd.setDate(scheduleEnd.getDate() - 1);
    periodForm.endsOn = toLocalDate(scheduleEnd);
}
function periodState(period) {
    if (!period.isActive) return { label: 'Dinonaktifkan', detail: 'Tidak dapat diisi tenant', class: 'bg-slate-100 text-slate-600' };
    const today = localDate();
    if (today < period.startsOn) return { label: 'Terjadwal', detail: `Mulai ${dateLabel(period.startsOn)}`, class: 'bg-sky-100 text-sky-800' };
    if (today <= period.endsOn) return { label: 'Sedang berjalan', detail: 'Data periode sedang dikumpulkan', class: 'bg-emerald-100 text-emerald-800' };
    if (today <= period.dueOn) return { label: 'Masa pengiriman', detail: `Batas ${dateLabel(period.dueOn)}`, class: 'bg-amber-100 text-amber-800' };
    return { label: 'Selesai', detail: 'Batas pengiriman telah lewat', class: 'bg-violet-100 text-violet-800' };
}
function openTransition(tenant) {
    scheduling.value = tenant;
    transitionForm.effectiveOn = tenant.scheduledTransition?.effectiveOn ?? localDate();
    transitionForm.notes = tenant.scheduledTransition?.notes ?? '';
    transitionForm.clearErrors();
}
function saveTransition() {
    transitionForm.put(route('admin.post-incubation.transitions.schedule', scheduling.value.id), {
        preserveScroll: true,
        onSuccess: () => { scheduling.value = null; transitionForm.reset(); },
    });
}
function cancelTransition(tenant) {
    if (!confirm(`Batalkan jadwal perpindahan ${tenant.name} ke Pasca-Inkubasi?`)) return;
    router.delete(route('admin.post-incubation.transitions.cancel', tenant.id), { preserveScroll: true });
}
function togglePeriod(period) {
    router.patch(route('admin.post-incubation.periods.update', period.id), { isActive: !period.isActive }, { preserveScroll: true });
}
function openReview(report, status) {
    reviewing.value = report;
    reviewForm.status = status;
    reviewForm.reviewNotes = status === 'revision_required' ? (report.reviewNotes ?? '') : '';
    reviewForm.clearErrors();
}
function submitReview() {
    reviewForm.patch(route('admin.post-incubation.reports.review', reviewing.value.id), {
        preserveScroll: true,
        onSuccess: () => { reviewing.value = null; reviewForm.reset(); },
    });
}
const money = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value ?? 0));
const number = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value ?? 0));
</script>

<template>
    <Head title="Pasca-Inkubasi" />
    <AuthenticatedLayout>
        <main class="brand-page px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <header class="brand-hero rounded-[2rem] p-6 sm:p-8">
                    <p class="brand-kicker text-xs">Monitoring alumni tenant</p>
                    <h1 class="mt-2 text-3xl font-black text-white">Pasca-Inkubasi</h1>
                    <p class="mt-2 max-w-3xl text-sm leading-6 text-brand-100">Tentukan kapan tenant masuk Pasca-Inkubasi, atur periode, periksa laporan perkembangan, dan lihat tren usaha tenant.</p>
                </header>

                <section class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <article v-for="item in [['Total laporan', totals.all], ['Menunggu pemeriksaan', totals.submitted], ['Perlu diperbaiki', totals.revisionRequired], ['Terverifikasi', totals.verified]]" :key="item[0]" class="brand-card rounded-2xl p-5"><p class="text-sm text-slate-500">{{ item[0] }}</p><p class="mt-2 text-3xl font-black text-slate-900">{{ item[1] ?? 0 }}</p></article>
                </section>

                <nav class="grid gap-2 rounded-2xl border border-slate-200 bg-white p-2 shadow-sm sm:grid-cols-2 xl:grid-cols-4">
                    <button v-for="tab in tabs" :key="tab.key" type="button" class="rounded-xl px-4 py-3 text-sm font-black transition" :class="activeTab === tab.key ? 'bg-emerald-700 text-white shadow' : 'text-slate-600 hover:bg-slate-50'" @click="activeTab = tab.key">{{ tab.label }}</button>
                </nav>

                <section v-if="activeTab === 'transitions'" class="brand-card overflow-hidden rounded-3xl">
                    <div class="border-b border-slate-100 p-5 sm:p-6">
                        <p class="brand-section-kicker">Keputusan admin</p>
                        <h2 class="mt-1 text-xl font-black text-slate-900">Penetapan fase tenant</h2>
                        <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">Admin menentukan tanggal efektif. Sistem tidak menilai kelulusan materi atau tes sebagai syarat perpindahan; pada tanggal tersebut status tenant otomatis menjadi Pasca-Inkubasi.</p>
                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-2xl bg-sky-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-sky-700">Masa-Inkubasi</p><p class="mt-1 text-2xl font-black text-sky-950">{{ transitionTotals.incubation }}</p></div>
                            <div class="rounded-2xl bg-amber-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-amber-700">Terjadwal</p><p class="mt-1 text-2xl font-black text-amber-950">{{ transitionTotals.scheduled }}</p></div>
                            <div class="rounded-2xl bg-emerald-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Pasca-Inkubasi</p><p class="mt-1 text-2xl font-black text-emerald-950">{{ transitionTotals.postIncubation }}</p></div>
                        </div>
                    </div>
                    <div v-if="!transitionTenants.length" class="p-12 text-center text-sm text-slate-500">Belum ada tenant pada Masa-Inkubasi atau Pasca-Inkubasi.</div>
                    <div v-else class="divide-y divide-slate-100">
                        <article v-for="tenant in transitionTenants" :key="tenant.id" class="p-5 sm:p-6">
                            <div class="grid gap-5 lg:grid-cols-[minmax(0,1fr)_minmax(280px,0.8fr)_auto] lg:items-center">
                                <div>
                                    <div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ tenant.name }}</h3><span class="rounded-full px-2.5 py-1 text-[10px] font-black" :class="tenant.currentStage === 'Pasca-Inkubasi' ? 'bg-emerald-100 text-emerald-800' : 'bg-sky-100 text-sky-800'">{{ tenant.currentStage }}</span></div>
                                    <p class="mt-1 text-sm text-slate-500">{{ tenant.programName }} · {{ tenant.ownerName }}<span v-if="tenant.ownerEmail"> · {{ tenant.ownerEmail }}</span></p>
                                </div>
                                <div v-if="tenant.scheduledTransition" class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-wide text-amber-700">Dijadwalkan</p><p class="mt-1 font-black text-amber-950">{{ tenant.scheduledTransition.effectiveOn }}</p><p class="mt-1 text-xs leading-5 text-amber-800">Oleh {{ tenant.scheduledTransition.decidedBy }}<span v-if="tenant.scheduledTransition.notes"> · {{ tenant.scheduledTransition.notes }}</span></p>
                                </div>
                                <div v-else-if="tenant.currentStage === 'Pasca-Inkubasi'" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Masa pemantauan dua tahun</p>
                                    <p v-if="tenant.postIncubationWindow" class="mt-1 font-black text-emerald-950">{{ dateLabel(tenant.postIncubationWindow.startsOn) }} – {{ dateLabel(tenant.postIncubationWindow.endsOn) }}</p>
                                    <p v-else class="mt-1 font-black text-emerald-950">Riwayat tanggal belum tersedia</p>
                                    <p v-if="tenant.lastAppliedTransition?.decidedBy" class="mt-1 text-xs text-emerald-800">Keputusan {{ tenant.lastAppliedTransition.decidedBy }}</p>
                                </div>
                                <div v-else class="rounded-2xl border border-slate-200 bg-slate-50 p-4 text-sm text-slate-500">Belum memiliki jadwal perpindahan.</div>
                                <div v-if="tenant.currentStage === 'Masa-Inkubasi'" class="flex flex-wrap gap-2 lg:justify-end">
                                    <button type="button" class="rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-black text-white" @click="openTransition(tenant)">{{ tenant.scheduledTransition ? 'Ubah jadwal' : 'Tetapkan tanggal' }}</button>
                                    <button v-if="tenant.scheduledTransition" type="button" class="rounded-xl border border-rose-200 px-4 py-2.5 text-sm font-bold text-rose-700" @click="cancelTransition(tenant)">Batalkan</button>
                                </div>
                                <span v-else class="text-right text-sm font-bold text-emerald-700">Fase aktif ✓</span>
                            </div>
                            <details v-if="tenant.history.length" class="mt-4 rounded-xl border border-slate-100 bg-slate-50 px-4 py-3"><summary class="cursor-pointer text-xs font-bold text-slate-600">Lihat riwayat keputusan ({{ tenant.history.length }})</summary><div class="mt-3 space-y-2"><div v-for="history in tenant.history" :key="history.id" class="flex flex-col gap-1 border-t border-slate-200 pt-2 text-xs text-slate-600 sm:flex-row sm:items-center sm:justify-between"><span>{{ history.fromStage }} → {{ history.toStage }} · {{ history.effectiveOn }}</span><span class="font-bold uppercase" :class="history.status === 'applied' ? 'text-emerald-700' : history.status === 'scheduled' ? 'text-amber-700' : 'text-slate-500'">{{ history.status }}</span></div></div></details>
                        </article>
                    </div>
                </section>

                <section v-else-if="activeTab === 'periods'" class="space-y-5">
                    <div class="brand-card rounded-3xl p-5 sm:p-6">
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                            <div class="max-w-3xl">
                                <p class="brand-section-kicker">Jadwal ditentukan admin</p>
                                <h2 class="mt-1 text-xl font-black text-slate-900">Atur rentang laporan selama dua tahun</h2>
                                <p class="mt-2 text-sm leading-6 text-slate-500">Buat periode bulanan, triwulan, semester, tahunan, atau rentang khusus. Tenant hanya melihat periode aktif yang berada di dalam masa Pasca-Inkubasinya.</p>
                            </div>
                            <button type="button" class="shrink-0 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white shadow-sm" @click="openPeriodForm()">+ Buat Jadwal Laporan</button>
                        </div>
                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            <div class="rounded-2xl bg-slate-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-slate-500">Total jadwal</p><p class="mt-1 text-2xl font-black text-slate-900">{{ periods.length }}</p></div>
                            <div class="rounded-2xl bg-emerald-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-emerald-700">Dapat diakses tenant</p><p class="mt-1 text-2xl font-black text-emerald-950">{{ periods.filter(period => period.isActive).length }}</p></div>
                            <div class="rounded-2xl bg-sky-50 p-4"><p class="text-xs font-bold uppercase tracking-wide text-sky-700">Program tersedia</p><p class="mt-1 text-2xl font-black text-sky-950">{{ programs.length }}</p></div>
                        </div>
                    </div>

                    <div v-if="!periods.length" class="brand-card rounded-3xl px-6 py-16 text-center">
                        <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl bg-emerald-50 text-2xl">🗓️</div>
                        <h3 class="mt-4 font-black text-slate-900">Belum ada jadwal laporan</h3>
                        <p class="mx-auto mt-2 max-w-lg text-sm leading-6 text-slate-500">Buat periode pertama untuk menentukan data dari tanggal berapa sampai tanggal berapa yang perlu dilaporkan tenant.</p>
                        <button type="button" class="mt-5 rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white" @click="openPeriodForm()">Buat periode pertama</button>
                    </div>

                    <div v-else class="brand-card overflow-hidden rounded-3xl">
                        <div class="hidden lg:block">
                            <table class="w-full table-fixed border-collapse text-left">
                                <thead class="bg-slate-50">
                                    <tr class="border-b border-slate-200 text-[11px] font-black uppercase tracking-[0.12em] text-slate-500">
                                        <th class="w-[24%] px-4 py-3">Periode</th>
                                        <th class="w-[19%] px-4 py-3">Rentang</th>
                                        <th class="w-[13%] px-4 py-3">Batas</th>
                                        <th class="w-[8%] px-3 py-3 text-center">Isi</th>
                                        <th class="w-[18%] px-4 py-3">Status</th>
                                        <th class="w-[18%] px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="period in periods" :key="period.id" class="align-middle transition hover:bg-slate-50/80">
                                        <td class="px-4 py-4">
                                            <p class="truncate text-sm font-black text-slate-900" :title="period.name">{{ period.name }}</p>
                                            <p class="mt-1 truncate text-[11px] text-slate-500" :title="period.programName">{{ period.programName }}</p>
                                        </td>
                                        <td class="px-4 py-4">
                                            <p class="whitespace-nowrap text-xs font-bold text-slate-800">{{ dateLabel(period.startsOn) }}</p>
                                            <p class="mt-1 whitespace-nowrap text-[11px] text-slate-500">→ {{ dateLabel(period.endsOn) }}</p>
                                        </td>
                                        <td class="px-4 py-4">
                                            <p class="whitespace-nowrap text-xs font-black text-amber-700">{{ dateLabel(period.dueOn) }}</p>
                                        </td>
                                        <td class="px-3 py-4 text-center">
                                            <span class="inline-flex min-w-8 justify-center rounded-full bg-slate-100 px-2 py-1 text-xs font-black text-slate-700">{{ period.reportCount }}</span>
                                        </td>
                                        <td class="px-4 py-4">
                                            <span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-black" :class="periodState(period).class">{{ periodState(period).label }}</span>
                                            <p class="mt-1 truncate text-[11px] text-slate-500" :title="periodState(period).detail">{{ periodState(period).detail }}</p>
                                        </td>
                                        <td class="px-4 py-4">
                                            <div class="flex flex-col justify-end gap-1.5 xl:flex-row">
                                                <button type="button" class="whitespace-nowrap rounded-lg border border-slate-200 bg-white px-2.5 py-1.5 text-[11px] font-bold text-slate-700 hover:bg-slate-100" @click="openPeriodForm(period)">Edit</button>
                                                <button type="button" class="whitespace-nowrap rounded-lg border bg-white px-2.5 py-1.5 text-[11px] font-bold" :class="period.isActive ? 'border-rose-200 text-rose-700 hover:bg-rose-50' : 'border-emerald-200 text-emerald-700 hover:bg-emerald-50'" @click="togglePeriod(period)">{{ period.isActive ? 'Nonaktif' : 'Aktifkan' }}</button>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="divide-y divide-slate-100 lg:hidden">
                            <article v-for="period in periods" :key="`mobile-${period.id}`" class="p-4">
                                <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="truncate text-sm font-black text-slate-900">{{ period.name }}</p><p class="mt-1 truncate text-xs text-slate-500">{{ period.programName }}</p></div><span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-black" :class="periodState(period).class">{{ periodState(period).label }}</span></div>
                                <div class="mt-3 grid grid-cols-2 gap-2 text-xs"><div class="rounded-xl bg-slate-50 p-3"><p class="text-[10px] font-bold uppercase text-slate-400">Rentang</p><p class="mt-1 font-bold text-slate-700">{{ dateLabel(period.startsOn) }}</p><p class="text-slate-500">→ {{ dateLabel(period.endsOn) }}</p></div><div class="rounded-xl bg-amber-50 p-3"><p class="text-[10px] font-bold uppercase text-amber-600">Batas kirim</p><p class="mt-1 font-bold text-amber-800">{{ dateLabel(period.dueOn) }}</p><p class="text-amber-700">{{ period.reportCount }} laporan</p></div></div>
                                <div class="mt-3 flex gap-2"><button type="button" class="flex-1 rounded-lg border border-slate-200 px-3 py-2 text-xs font-bold text-slate-700" @click="openPeriodForm(period)">Edit</button><button type="button" class="flex-1 rounded-lg border px-3 py-2 text-xs font-bold" :class="period.isActive ? 'border-rose-200 text-rose-700' : 'border-emerald-200 text-emerald-700'" @click="togglePeriod(period)">{{ period.isActive ? 'Nonaktifkan' : 'Aktifkan' }}</button></div>
                            </article>
                        </div>
                    </div>
                </section>

                <section v-else-if="activeTab === 'reports'" class="brand-card overflow-hidden rounded-3xl">
                    <div class="border-b border-slate-100 p-5 sm:p-6"><h2 class="text-xl font-black text-slate-900">Laporan tenant</h2><p class="mt-1 text-sm text-slate-500">Hanya laporan berstatus dikirim yang dapat diverifikasi atau dikembalikan.</p></div>
                    <div v-if="!reports.length" class="p-12 text-center text-sm text-slate-500">Belum ada laporan tenant.</div>
                    <div v-else class="divide-y divide-slate-100">
                        <article v-for="report in reports" :key="report.id" class="p-5 sm:p-6">
                            <div class="flex flex-col gap-4 lg:flex-row lg:items-start lg:justify-between"><div><div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ report.tenantName }}</h3><span class="rounded-full px-2.5 py-1 text-[10px] font-black" :class="statusClass[report.status]">{{ statusLabel[report.status] }}</span></div><p class="mt-1 text-sm text-slate-500">{{ report.programName }} · {{ report.periodName }} · {{ report.ownerName }}</p></div><div v-if="report.status === 'submitted'" class="flex flex-wrap gap-2"><button type="button" class="rounded-xl border border-rose-200 px-4 py-2 text-sm font-bold text-rose-700" @click="openReview(report, 'revision_required')">Minta perbaikan</button><button type="button" class="rounded-xl bg-emerald-700 px-4 py-2 text-sm font-bold text-white" @click="openReview(report, 'verified')">Verifikasi</button></div></div>
                            <dl class="mt-5 grid gap-3 rounded-2xl bg-slate-50 p-4 sm:grid-cols-2 lg:grid-cols-4"><div><dt class="text-xs text-slate-400">Omzet</dt><dd class="mt-1 font-black">{{ money(report.revenueAmount) }}</dd></div><div><dt class="text-xs text-slate-400">Produksi</dt><dd class="mt-1 font-black">{{ number(report.productionQuantity) }} {{ report.productionUnit }}</dd></div><div><dt class="text-xs text-slate-400">Terjual</dt><dd class="mt-1 font-black">{{ number(report.soldQuantity) }} {{ report.productionUnit }}</dd></div><div><dt class="text-xs text-slate-400">Tenaga kerja</dt><dd class="mt-1 font-black">{{ report.employeeCount ?? 0 }} orang</dd></div></dl>
                            <p v-if="report.reviewNotes" class="mt-4 rounded-xl bg-amber-50 p-3 text-sm text-amber-900"><strong>Catatan:</strong> {{ report.reviewNotes }}</p>
                        </article>
                    </div>
                </section>

                <section v-else class="brand-card rounded-3xl p-5 sm:p-6">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between"><div><h2 class="text-xl font-black text-slate-900">Grafik laporan terverifikasi</h2><p class="mt-1 text-sm text-slate-500">Data kosong tidak dianggap sebagai angka nol.</p></div><select v-if="chartSeries.length" v-model="selectedChartTenant" class="rounded-xl border-slate-200 text-sm"><option v-for="series in chartSeries" :key="series.tenantId" :value="series.tenantId">{{ series.tenantName }} — {{ series.programName }}</option></select></div>
                    <div v-if="!selectedSeries" class="py-16 text-center text-sm text-slate-500">Grafik akan muncul setelah ada laporan yang diverifikasi.</div>
                    <div v-else class="mt-6 grid gap-5 xl:grid-cols-2">
                        <article class="rounded-2xl bg-slate-50 p-4 sm:p-5">
                            <h3 class="font-black text-slate-900">Tren omzet</h3>
                            <p class="mb-4 mt-1 text-xs text-slate-500">Perubahan omzet pada setiap periode laporan.</p>
                            <LineChart :labels="chartLabels" :series="revenueSeries" value-format="currency" />
                        </article>
                        <article class="rounded-2xl bg-slate-50 p-4 sm:p-5">
                            <h3 class="font-black text-slate-900">Produksi dan penjualan</h3>
                            <p class="mb-4 mt-1 text-xs text-slate-500">Perbandingan jumlah diproduksi dan terjual dalam {{ productionUnit }}.</p>
                            <LineChart :labels="chartLabels" :series="operationalSeries" :suffix="productionUnit" />
                        </article>
                        <article class="rounded-2xl bg-slate-50 p-4 sm:p-5 xl:col-span-2">
                            <h3 class="font-black text-slate-900">Perkembangan tenaga kerja</h3>
                            <p class="mb-4 mt-1 text-xs text-slate-500">Jumlah tenaga kerja aktif yang dilaporkan tenant.</p>
                            <LineChart :labels="chartLabels" :series="employeeSeries" suffix="orang" />
                        </article>
                    </div>
                </section>
            </div>
        </main>

        <Teleport to="body">
        <div v-if="scheduling" class="fixed inset-0 flex items-center justify-center bg-slate-950/50 p-4" style="z-index: 2147483647" @click.self="scheduling = null"><form class="w-full max-w-xl rounded-3xl bg-white p-6 shadow-2xl sm:p-8" @submit.prevent="saveTransition"><p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-700">Keputusan fase tenant</p><h2 class="mt-2 text-2xl font-black">{{ scheduling.name }}</h2><p class="mt-2 text-sm leading-6 text-slate-500">Tetapkan tanggal mulai Pasca-Inkubasi. Jika memilih hari ini atau tanggal sebelumnya, perubahan langsung diterapkan setelah disimpan.</p><div class="mt-6"><label class="text-sm font-bold">Tanggal efektif Pasca-Inkubasi</label><input v-model="transitionForm.effectiveOn" required type="date" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="transitionForm.errors.effectiveOn" /></div><div class="mt-5"><label class="text-sm font-bold">Catatan keputusan <span class="font-normal text-slate-400">(opsional)</span></label><textarea v-model="transitionForm.notes" rows="4" maxlength="2000" placeholder="Contoh: Pembinaan Masa-Inkubasi telah dinyatakan selesai oleh tim pengelola." class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="transitionForm.errors.notes || transitionForm.errors.tenant" /></div><div class="mt-7 flex justify-end gap-3"><button type="button" class="rounded-xl px-5 py-3 text-sm font-bold text-slate-600" @click="scheduling = null">Batal</button><button :disabled="transitionForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white disabled:opacity-50">Simpan Keputusan</button></div></form></div>

        <div v-if="showPeriodForm" class="fixed inset-0 flex items-start justify-center overflow-y-auto bg-slate-950/55 p-3 sm:items-center sm:p-4" style="z-index: 2147483647" @click.self="closePeriodForm">
            <form class="max-h-[calc(100vh-2rem)] w-full max-w-3xl overflow-y-auto rounded-3xl bg-white shadow-2xl" @submit.prevent="savePeriod">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-5 sm:px-8">
                    <div><p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-700">Jadwal laporan Pasca-Inkubasi</p><h2 class="mt-2 text-2xl font-black text-slate-900">{{ editingPeriod ? 'Edit satu periode' : 'Susun rangkaian laporan' }}</h2><p class="mt-1 text-sm leading-6 text-slate-500">{{ editingPeriod ? 'Perbaiki tanggal atau nama periode yang dipilih.' : 'Satu pengaturan akan membuat laporan berulang sepanjang rentang pemantauan.' }}</p></div>
                    <button type="button" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-500" aria-label="Tutup" @click="closePeriodForm">×</button>
                </header>

                <div class="space-y-6 px-6 py-6 sm:px-8">
                    <div v-if="!editingPeriod" class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-950"><strong>Pengisian dilakukan berulang.</strong> Contoh: pola triwulan selama dua tahun akan membuat delapan periode laporan. Tenant mengisi satu laporan pada setiap periode, bukan hanya sekali.</div>

                    <div>
                        <label class="text-sm font-bold text-slate-800">Program tenant <span class="text-rose-600">*</span></label>
                        <select v-model="periodForm.programId" required class="mt-2 w-full rounded-xl border-slate-200">
                            <option value="">Pilih program yang akan menerima laporan</option>
                            <option v-for="program in programs" :key="program.id" :value="program.id">{{ program.name }}</option>
                        </select>
                        <p v-if="periodForm.programId" class="mt-1 text-xs text-slate-500">{{ programs.find(program => program.id === Number(periodForm.programId))?.postTenantCount ?? 0 }} tenant Pasca-Inkubasi akan mengikuti jadwal ini.</p>
                        <InputError :message="periodForm.errors.programId" />
                    </div>

                    <div v-if="!editingPeriod">
                        <label class="text-sm font-bold text-slate-800">Laporan diisi setiap</label>
                        <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-5">
                            <button v-for="option in [{ value: 'monthly', label: '1 bulan' }, { value: 'quarterly', label: '3 bulan' }, { value: 'semester', label: '6 bulan' }, { value: 'annual', label: '12 bulan' }, { value: 'custom', label: 'Atur sendiri' }]" :key="option.value" type="button" class="rounded-xl border px-3 py-2.5 text-xs font-black" :class="periodPreset === option.value ? 'border-emerald-600 bg-emerald-50 text-emerald-800' : 'border-slate-200 text-slate-600'" @click="periodPreset = option.value; periodForm.frequency = option.value">{{ option.label }}</button>
                        </div>
                        <div v-if="periodPreset === 'custom'" class="mt-3 max-w-sm"><label class="text-xs font-bold text-slate-600">Jarak setiap laporan</label><div class="mt-1 flex overflow-hidden rounded-xl border border-slate-200"><input v-model="periodForm.customIntervalMonths" type="number" min="1" max="24" class="min-w-0 flex-1 border-0 focus:ring-0" /><span class="flex items-center bg-slate-50 px-4 text-sm font-bold text-slate-600">bulan</span></div><InputError :message="periodForm.errors.customIntervalMonths" /></div>
                        <p class="mt-2 text-xs text-slate-500">Pola menentukan berapa kali tenant harus mengirim laporan dalam rentang pemantauan.</p>
                    </div>

                    <div class="grid gap-4 sm:grid-cols-2">
                        <div>
                            <label class="text-sm font-bold text-slate-800">{{ editingPeriod ? 'Mulai periode' : 'Mulai pemantauan' }} <span class="text-rose-600">*</span></label>
                            <input v-model="periodForm.startsOn" required type="date" class="mt-2 w-full rounded-xl border-slate-200" @change="applyPeriodPreset" />
                            <p class="mt-1 text-xs text-slate-500">Tanggal pertama data dicatat.</p>
                            <InputError :message="periodForm.errors.startsOn" />
                        </div>
                        <div>
                            <label class="text-sm font-bold text-slate-800">{{ editingPeriod ? 'Akhir periode' : 'Selesai pemantauan' }} <span class="text-rose-600">*</span></label>
                            <input v-model="periodForm.endsOn" required type="date" class="mt-2 w-full rounded-xl border-slate-200" />
                            <p class="mt-1 text-xs text-slate-500">Tanggal terakhir data dicatat.</p>
                            <InputError :message="periodForm.errors.endsOn" />
                        </div>
                    </div>

                    <div v-if="!editingPeriod">
                        <label class="text-sm font-bold text-slate-800">Waktu pengiriman setelah periode berakhir <span class="text-rose-600">*</span></label>
                        <div class="mt-2 flex max-w-sm overflow-hidden rounded-xl border border-slate-200"><input v-model="periodForm.submissionGraceDays" required type="number" min="0" max="90" class="min-w-0 flex-1 border-0 focus:ring-0" /><span class="flex items-center bg-slate-50 px-4 text-sm font-bold text-slate-600">hari</span></div>
                        <p class="mt-1 text-xs text-slate-500">Contoh: 10 hari berarti setiap laporan harus dikirim maksimal 10 hari setelah periodenya selesai.</p>
                        <InputError :message="periodForm.errors.submissionGraceDays" />
                    </div>
                    <div v-else>
                        <label class="text-sm font-bold text-slate-800">Batas kirim <span class="text-rose-600">*</span></label>
                        <input v-model="periodForm.dueOn" required type="date" class="mt-2 w-full rounded-xl border-slate-200" />
                        <InputError :message="periodForm.errors.dueOn" />
                    </div>

                    <div v-if="editingPeriod">
                        <label class="text-sm font-bold text-slate-800">Nama yang ditampilkan kepada tenant <span class="text-rose-600">*</span></label>
                        <input v-model="periodForm.name" required maxlength="120" placeholder="Contoh: Laporan Triwulan Jan–Mar 2027" class="mt-2 w-full rounded-xl border-slate-200" />
                        <p class="mt-1 text-xs text-slate-500">Nama yang terlihat pada akun tenant.</p>
                        <InputError :message="periodForm.errors.name" />
                    </div>

                    <div v-if="!editingPeriod && schedulePreview" class="overflow-hidden rounded-2xl border border-emerald-200 bg-emerald-50">
                        <div class="border-b border-emerald-200 p-4 sm:p-5">
                            <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Hasil jadwal {{ schedulePreview.frequencyLabel }}</p>
                            <p class="mt-2 text-xl font-black text-emerald-950">{{ schedulePreview.items.length }} kali pengisian laporan</p>
                            <p class="mt-1 text-sm leading-6 text-emerald-800">Tenant mengisi laporan setiap {{ schedulePreview.months }} bulan, dari {{ dateLabel(periodForm.startsOn) }} sampai {{ dateLabel(periodForm.endsOn) }}.</p>
                        </div>
                        <div class="max-h-64 divide-y divide-emerald-100 overflow-y-auto bg-white">
                            <div v-for="item in schedulePreview.items" :key="item.number" class="grid gap-2 px-4 py-3 text-sm sm:grid-cols-[auto_minmax(0,1fr)_auto] sm:items-center sm:px-5">
                                <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-100 text-xs font-black text-emerald-800">{{ item.number }}</span>
                                <div><p class="font-bold text-slate-800">{{ dateLabel(item.startsOn) }} – {{ dateLabel(item.endsOn) }}</p><p class="text-xs text-slate-500">Data usaha pada rentang ini</p></div>
                                <p class="text-xs font-bold text-amber-700">Kirim ≤ {{ dateLabel(item.dueOn) }}</p>
                            </div>
                        </div>
                    </div>
                    <div v-else-if="editingPeriod && periodForm.startsOn && periodForm.endsOn" class="rounded-2xl border border-emerald-200 bg-emerald-50 p-4">
                        <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Ringkasan periode</p>
                        <p class="mt-2 font-black text-emerald-950">{{ dateLabel(periodForm.startsOn) }} – {{ dateLabel(periodForm.endsOn) }}</p>
                        <p class="mt-1 text-sm text-emerald-800">Batas kirim {{ dateLabel(periodForm.dueOn) }}.</p>
                    </div>
                </div>

                <footer class="flex flex-wrap justify-end gap-3 border-t border-slate-200 bg-white px-6 py-4 sm:px-8">
                    <button type="button" class="rounded-xl px-5 py-3 text-sm font-bold text-slate-600" @click="closePeriodForm">Batal</button>
                    <button :disabled="periodForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white disabled:opacity-50">{{ editingPeriod ? 'Simpan Perubahan' : `Buat ${schedulePreview?.items.length ?? 0} Periode` }}</button>
                </footer>
            </form>
        </div>

        <div v-if="reviewing" class="fixed inset-0 flex items-center justify-center bg-slate-950/50 p-4" style="z-index: 2147483647" @click.self="reviewing = null"><form class="w-full max-w-xl rounded-3xl bg-white p-6 shadow-2xl sm:p-8" @submit.prevent="submitReview"><p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-700">Pemeriksaan laporan</p><h2 class="mt-2 text-2xl font-black">{{ reviewing.tenantName }} · {{ reviewing.periodName }}</h2><p class="mt-2 text-sm text-slate-500">{{ reviewForm.status === 'verified' ? 'Data akan masuk ke grafik perkembangan.' : 'Laporan akan dibuka kembali agar tenant dapat memperbaikinya.' }}</p><div class="mt-6"><label class="text-sm font-bold">Catatan {{ reviewForm.status === 'revision_required' ? '(wajib)' : '(opsional)' }}</label><textarea v-model="reviewForm.reviewNotes" rows="4" maxlength="5000" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="reviewForm.errors.reviewNotes || reviewForm.errors.status" /></div><div class="mt-7 flex justify-end gap-3"><button type="button" class="rounded-xl px-5 py-3 text-sm font-bold text-slate-600" @click="reviewing = null">Batal</button><button :disabled="reviewForm.processing" class="rounded-xl px-5 py-3 text-sm font-black text-white disabled:opacity-50" :class="reviewForm.status === 'verified' ? 'bg-emerald-700' : 'bg-rose-700'">{{ reviewForm.status === 'verified' ? 'Verifikasi Laporan' : 'Kirim Perbaikan' }}</button></div></form></div>
        </Teleport>
    </AuthenticatedLayout>
</template>
