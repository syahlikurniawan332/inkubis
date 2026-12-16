<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import InputError from '@/Components/InputError.vue';
import LineChart from '@/Components/LineChart.vue';
import { Head, useForm } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    periods: { type: Array, default: () => [] },
    chartSeries: { type: Array, default: () => [] },
    tenantName: String,
    isEligible: { type: Boolean, default: false },
    currentStage: { type: String, default: '-' },
    postIncubationWindow: { type: Object, default: null },
});

const editing = ref(null);
const productionUnitPreset = ref('');
const productionUnitOptions = [
    { value: 'unit', label: 'Unit' },
    { value: 'pcs', label: 'Pcs / buah' },
    { value: 'kemasan', label: 'Kemasan' },
    { value: 'kotak', label: 'Kotak' },
    { value: 'botol', label: 'Botol' },
    { value: 'porsi', label: 'Porsi' },
    { value: 'kg', label: 'Kilogram (kg)' },
    { value: 'gram', label: 'Gram (g)' },
    { value: 'liter', label: 'Liter (L)' },
    { value: 'ml', label: 'Mililiter (ml)' },
    { value: 'layanan', label: 'Layanan / jasa' },
];
const statusLabel = { draft: 'Draf', submitted: 'Menunggu pemeriksaan', revision_required: 'Perlu diperbaiki', verified: 'Terverifikasi' };
const statusClass = { draft: 'bg-slate-100 text-slate-700', submitted: 'bg-amber-100 text-amber-800', revision_required: 'bg-rose-100 text-rose-800', verified: 'bg-emerald-100 text-emerald-800' };
const reportForm = useForm({ revenueAmount: '', productionQuantity: '', productionUnit: '', soldQuantity: '', employeeCount: '', achievements: '', obstacles: '', assistanceNeeds: '', additionalNotes: '' });
const submitForm = useForm({});
const verifiedComparison = computed(() => props.chartSeries.slice(-2));
const latest = computed(() => verifiedComparison.value.at(-1) ?? null);
const previous = computed(() => verifiedComparison.value.at(-2) ?? null);
const chartLabels = computed(() => props.chartSeries.map(item => item.period));
const chartProductionUnit = computed(() => props.chartSeries.find(item => item.unit)?.unit ?? 'unit');
const revenueSeries = computed(() => [{ label: 'Omzet', color: '#059669', values: props.chartSeries.map(item => item.revenue) }]);
const operationalSeries = computed(() => [
    { label: 'Diproduksi', color: '#0ea5e9', values: props.chartSeries.map(item => item.production) },
    { label: 'Terjual', color: '#f59e0b', values: props.chartSeries.map(item => item.sold) },
]);
const employeeSeries = computed(() => [{ label: 'Tenaga kerja', color: '#8b5cf6', values: props.chartSeries.map(item => item.employees) }]);

function openForm(period) {
    const report = period.report ?? {};
    const savedUnit = report.productionUnit ?? '';
    editing.value = period;
    reportForm.revenueAmount = report.revenueAmount ?? '';
    reportForm.productionQuantity = report.productionQuantity ?? '';
    reportForm.productionUnit = savedUnit;
    productionUnitPreset.value = savedUnit
        ? (productionUnitOptions.some(option => option.value === savedUnit) ? savedUnit : 'custom')
        : '';
    reportForm.soldQuantity = report.soldQuantity ?? '';
    reportForm.employeeCount = report.employeeCount ?? '';
    reportForm.achievements = report.achievements ?? '';
    reportForm.obstacles = report.obstacles ?? '';
    reportForm.assistanceNeeds = report.assistanceNeeds ?? '';
    reportForm.additionalNotes = report.additionalNotes ?? '';
    reportForm.clearErrors();
}
function selectProductionUnit() {
    if (productionUnitPreset.value === 'custom') {
        reportForm.productionUnit = '';
        return;
    }

    reportForm.productionUnit = productionUnitPreset.value;
}
function saveReport() {
    reportForm.put(route('tenant.post-incubation.reports.save', editing.value.id), {
        preserveScroll: true,
        onSuccess: () => { editing.value = null; productionUnitPreset.value = ''; reportForm.reset(); },
    });
}
function submitReport(period) {
    if (!confirm(`Kirim laporan ${period.name}? Laporan akan dikunci selama pemeriksaan.`)) return;
    submitForm.post(route('tenant.post-incubation.reports.submit', period.id), { preserveScroll: true });
}
function change(current, prior) {
    const a = Number(current ?? 0);
    const b = Number(prior ?? 0);
    if (!b) return null;
    return ((a - b) / b) * 100;
}
const money = value => new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 }).format(Number(value ?? 0));
const number = value => new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(Number(value ?? 0));
const percent = value => value === null ? 'Belum dapat dibandingkan' : `${value >= 0 ? '+' : ''}${new Intl.NumberFormat('id-ID', { maximumFractionDigits: 1 }).format(value)}%`;
const localDate = () => {
    const now = new Date();
    return new Date(now.getTime() - (now.getTimezoneOffset() * 60000)).toISOString().slice(0, 10);
};
const dateLabel = value => value
    ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'long', year: 'numeric' }).format(new Date(`${value}T00:00:00`))
    : '-';
function periodState(period) {
    if (!period.isActive) return { label: 'Dinonaktifkan admin', detail: 'Periode ini sementara tidak dapat diisi.', class: 'bg-slate-100 text-slate-600' };
    const today = localDate();
    if (today < period.startsOn) return { label: 'Belum dimulai', detail: `Form dibuka mulai ${dateLabel(period.startsOn)}.`, class: 'bg-sky-100 text-sky-800' };
    if (today <= period.endsOn) return { label: 'Sedang berjalan', detail: `Catat aktivitas usaha sampai ${dateLabel(period.endsOn)}.`, class: 'bg-emerald-100 text-emerald-800' };
    if (today <= period.dueOn) return { label: 'Waktunya mengirim', detail: `Kirim paling lambat ${dateLabel(period.dueOn)}.`, class: 'bg-amber-100 text-amber-800' };
    return { label: 'Sudah berakhir', detail: `Batas pengiriman ${dateLabel(period.dueOn)} telah lewat.`, class: 'bg-rose-100 text-rose-800' };
}
</script>

<template>
    <Head title="Laporan Pasca-Inkubasi" />
    <AuthenticatedLayout>
        <main class="brand-page px-4 py-8 sm:px-6 lg:px-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <header class="brand-hero rounded-[2rem] p-6 sm:p-8"><p class="brand-kicker text-xs">Tahap 4 · Pasca-Inkubasi</p><h1 class="mt-2 text-3xl font-black text-white">Laporan Perkembangan Usaha</h1><p class="mt-2 max-w-3xl text-sm leading-6 text-brand-100">{{ tenantName }} · {{ isEligible ? 'Isi laporan per periode dan lihat perubahan usaha dari laporan yang telah diverifikasi.' : 'Wadah pemantauan usaha jangka panjang setelah menyelesaikan Masa-Inkubasi.' }}</p></header>

                <section v-if="!isEligible" class="brand-card overflow-hidden rounded-3xl">
                    <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[auto_minmax(0,1fr)] lg:items-center">
                        <span class="flex h-20 w-20 items-center justify-center rounded-3xl bg-slate-100 text-3xl" aria-hidden="true">🔒</span>
                        <div>
                            <div class="flex flex-wrap items-center gap-3"><p class="brand-section-kicker">Belum aktif</p><span class="rounded-full bg-amber-100 px-3 py-1 text-xs font-black text-amber-800">Tahap saat ini: {{ currentStage }}</span></div>
                            <h2 class="mt-2 text-2xl font-black text-slate-900">Laporan dibuka pada tahap Pasca-Inkubasi</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-600">Setelah masa pembinaan selesai dan status usaha dipindahkan oleh sistem ke Pasca-Inkubasi, Anda dapat mengisi omzet, produksi, jumlah terjual, tenaga kerja, pencapaian, kendala, dan kebutuhan pendampingan pada setiap periode yang dibuka admin.</p>
                        </div>
                    </div>
                    <div class="grid gap-px border-t border-slate-100 bg-slate-100 sm:grid-cols-3">
                        <div class="bg-white p-5"><p class="text-xs font-black uppercase tracking-wider text-slate-400">1. Isi laporan</p><p class="mt-2 text-sm text-slate-600">Lengkapi indikator usaha pada periode aktif.</p></div>
                        <div class="bg-white p-5"><p class="text-xs font-black uppercase tracking-wider text-slate-400">2. Verifikasi admin</p><p class="mt-2 text-sm text-slate-600">Admin memeriksa data dan memberi catatan bila diperlukan.</p></div>
                        <div class="bg-white p-5"><p class="text-xs font-black uppercase tracking-wider text-slate-400">3. Lihat perkembangan</p><p class="mt-2 text-sm text-slate-600">Bandingkan omzet, produksi, penjualan, dan tenaga kerja.</p></div>
                    </div>
                </section>

                <template v-else>
                <section class="brand-card rounded-3xl p-5 sm:p-6">
                    <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <p class="brand-section-kicker">Masa pemantauan usaha</p>
                            <h2 class="mt-1 text-xl font-black text-slate-900">Laporan dibuka sesuai jadwal admin</h2>
                            <p class="mt-2 max-w-3xl text-sm leading-6 text-slate-500">Setiap laporan hanya mencatat kegiatan usaha dalam rentang tanggal yang ditampilkan. Jangan menjumlahkan data dari awal usaha.</p>
                        </div>
                        <div v-if="postIncubationWindow" class="shrink-0 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4">
                            <p class="text-xs font-black uppercase tracking-wide text-emerald-700">Periode Pasca-Inkubasi Anda</p>
                            <p class="mt-1 text-sm font-black text-emerald-950">{{ dateLabel(postIncubationWindow.startsOn) }}</p>
                            <p class="text-xs text-emerald-800">sampai {{ dateLabel(postIncubationWindow.endsOn) }}</p>
                        </div>
                    </div>
                    <div class="mt-5 grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-3">
                        <div class="bg-white p-4"><p class="text-xs font-black text-emerald-700">1 · CATAT</p><p class="mt-1 text-sm text-slate-600">Kumpulkan omzet, produksi, penjualan, dan tenaga kerja sesuai rentang data.</p></div>
                        <div class="bg-white p-4"><p class="text-xs font-black text-emerald-700">2 · SIMPAN DRAF</p><p class="mt-1 text-sm text-slate-600">Isi bertahap selama form masih dibuka oleh admin.</p></div>
                        <div class="bg-white p-4"><p class="text-xs font-black text-emerald-700">3 · KIRIM</p><p class="mt-1 text-sm text-slate-600">Periksa kembali lalu kirim sebelum batas waktu.</p></div>
                    </div>
                </section>

                <section v-if="latest" class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <article v-for="item in [
                        ['Omzet', money(latest.revenue), percent(change(latest.revenue, previous?.revenue))],
                        ['Produksi', `${number(latest.production)} ${latest.unit}`, percent(change(latest.production, previous?.production))],
                        ['Terjual', `${number(latest.sold)} ${latest.unit}`, percent(change(latest.sold, previous?.sold))],
                        ['Tenaga kerja', `${latest.employees} orang`, previous ? `${latest.employees - previous.employees >= 0 ? '+' : ''}${latest.employees - previous.employees} orang` : 'Belum dapat dibandingkan'],
                    ]" :key="item[0]" class="brand-card rounded-2xl p-5"><p class="text-sm text-slate-500">{{ item[0] }}</p><p class="mt-2 text-xl font-black text-slate-900">{{ item[1] }}</p><p class="mt-2 text-xs font-bold" :class="String(item[2]).startsWith('-') ? 'text-rose-600' : 'text-emerald-700'">{{ item[2] }} <span v-if="previous" class="font-normal text-slate-400">dari {{ previous.period }}</span></p></article>
                </section>

                <section class="brand-card rounded-3xl p-5 sm:p-6">
                    <div><p class="brand-section-kicker">Form laporan</p><h2 class="mt-1 text-xl font-black text-slate-900">Jadwal laporan Anda</h2><p class="mt-1 text-sm text-slate-500">Pilih periode yang sedang dibuka. Simpan sebagai draf, lalu kirim setelah lima indikator utama terisi.</p></div>
                    <div v-if="!periods.length" class="py-14 text-center text-sm text-slate-500">Belum ada periode laporan yang dibuka oleh admin.</div>
                    <div v-else class="mt-5 overflow-hidden rounded-2xl border border-slate-200">
                        <div class="hidden lg:block">
                            <table class="w-full table-fixed border-collapse text-left">
                                <thead class="bg-slate-50">
                                    <tr class="border-b border-slate-200 text-[11px] font-black uppercase tracking-[0.1em] text-slate-500">
                                        <th class="w-[24%] px-4 py-3">Periode</th>
                                        <th class="w-[19%] px-4 py-3">Rentang data</th>
                                        <th class="w-[13%] px-4 py-3">Batas kirim</th>
                                        <th class="w-[18%] px-4 py-3">Status</th>
                                        <th class="w-[26%] px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100 bg-white">
                                    <tr v-for="period in periods" :key="period.id" class="align-middle" :class="period.isOpen ? 'hover:bg-emerald-50/30' : 'bg-slate-50/50'">
                                        <td class="px-4 py-4">
                                            <p class="truncate text-sm font-black text-slate-900" :title="period.name">{{ period.name }}</p>
                                            <p v-if="period.report" class="mt-1 truncate text-[11px] text-slate-500">Omzet {{ money(period.report.revenueAmount) }}</p>
                                            <p v-if="period.report?.reviewNotes" class="mt-1 truncate text-[11px] font-bold text-amber-700" :title="period.report.reviewNotes">Catatan admin tersedia</p>
                                        </td>
                                        <td class="px-4 py-4"><p class="whitespace-nowrap text-xs font-bold text-slate-800">{{ dateLabel(period.startsOn) }}</p><p class="mt-1 whitespace-nowrap text-[11px] text-slate-500">→ {{ dateLabel(period.endsOn) }}</p></td>
                                        <td class="px-4 py-4"><p class="whitespace-nowrap text-xs font-black text-amber-700">{{ dateLabel(period.dueOn) }}</p></td>
                                        <td class="px-4 py-4"><span class="inline-flex whitespace-nowrap rounded-full px-2.5 py-1 text-[10px] font-black" :class="period.report ? statusClass[period.report.status] : periodState(period).class">{{ period.report ? statusLabel[period.report.status] : periodState(period).label }}</span><p class="mt-1 truncate text-[11px] text-slate-500" :title="periodState(period).detail">{{ periodState(period).detail }}</p></td>
                                        <td class="px-4 py-4">
                                            <div class="flex flex-wrap justify-end gap-1.5">
                                                <button v-if="period.isOpen && (!period.report || period.report.canEdit)" type="button" class="rounded-lg border border-emerald-200 bg-white px-3 py-2 text-xs font-bold text-emerald-700" @click="openForm(period)">{{ period.report ? 'Lanjutkan' : 'Isi laporan' }}</button>
                                                <button v-if="period.isOpen && period.report?.canEdit" type="button" :disabled="submitForm.processing" class="rounded-lg bg-emerald-700 px-3 py-2 text-xs font-black text-white disabled:opacity-50" @click="submitReport(period)">Kirim</button>
                                                <span v-if="!period.isOpen" class="text-[11px] font-bold text-slate-400">Belum dapat diisi</span>
                                            </div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="divide-y divide-slate-100 lg:hidden">
                            <article v-for="period in periods" :key="`mobile-${period.id}`" class="p-4" :class="period.isOpen ? 'bg-white' : 'bg-slate-50/60'">
                                <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="truncate text-sm font-black text-slate-900">{{ period.name }}</p><p class="mt-1 text-xs text-slate-500">{{ dateLabel(period.startsOn) }} – {{ dateLabel(period.endsOn) }}</p></div><span class="shrink-0 rounded-full px-2 py-1 text-[9px] font-black" :class="period.report ? statusClass[period.report.status] : periodState(period).class">{{ period.report ? statusLabel[period.report.status] : periodState(period).label }}</span></div>
                                <div class="mt-3 flex items-center justify-between rounded-xl bg-slate-100 px-3 py-2 text-xs"><span class="text-slate-500">Batas kirim</span><strong class="text-amber-700">{{ dateLabel(period.dueOn) }}</strong></div>
                                <dl v-if="period.report" class="mt-3 grid grid-cols-2 gap-2 text-xs"><div class="rounded-xl border border-slate-200 p-3"><dt class="text-slate-400">Omzet</dt><dd class="mt-1 font-bold">{{ money(period.report.revenueAmount) }}</dd></div><div class="rounded-xl border border-slate-200 p-3"><dt class="text-slate-400">Produksi / terjual</dt><dd class="mt-1 font-bold">{{ number(period.report.productionQuantity) }} / {{ number(period.report.soldQuantity) }} {{ period.report.productionUnit }}</dd></div></dl>
                                <p v-if="period.report?.reviewNotes" class="mt-3 rounded-xl bg-amber-50 p-3 text-xs text-amber-900"><strong>Catatan admin:</strong> {{ period.report.reviewNotes }}</p>
                                <div class="mt-3 flex gap-2"><button v-if="period.isOpen && (!period.report || period.report.canEdit)" type="button" class="flex-1 rounded-lg border border-emerald-200 px-3 py-2 text-xs font-bold text-emerald-700" @click="openForm(period)">{{ period.report ? 'Lanjutkan draf' : 'Isi laporan' }}</button><button v-if="period.isOpen && period.report?.canEdit" type="button" :disabled="submitForm.processing" class="flex-1 rounded-lg bg-emerald-700 px-3 py-2 text-xs font-black text-white" @click="submitReport(period)">Kirim</button><span v-if="!period.isOpen" class="text-xs font-bold text-slate-400">Form belum dapat diisi</span></div>
                            </article>
                        </div>
                    </div>
                    <InputError class="mt-4" :message="submitForm.errors.report || submitForm.errors.period" />
                </section>

                <section class="brand-card rounded-3xl p-5 sm:p-6">
                    <div><p class="brand-section-kicker">Riwayat terverifikasi</p><h2 class="mt-1 text-xl font-black text-slate-900">Grafik perkembangan usaha</h2><p class="mt-1 text-sm text-slate-500">Hanya laporan yang sudah diverifikasi admin yang ditampilkan.</p></div>
                    <div v-if="!chartSeries.length" class="py-14 text-center text-sm text-slate-500">Grafik akan muncul setelah laporan pertama diverifikasi.</div>
                    <div v-else class="mt-6 grid gap-5 xl:grid-cols-2">
                        <article class="rounded-2xl bg-slate-50 p-4 sm:p-5">
                            <h3 class="font-black text-slate-900">Tren omzet</h3>
                            <p class="mb-4 mt-1 text-xs text-slate-500">Perubahan omzet dari satu periode ke periode berikutnya.</p>
                            <LineChart :labels="chartLabels" :series="revenueSeries" value-format="currency" />
                        </article>
                        <article class="rounded-2xl bg-slate-50 p-4 sm:p-5">
                            <h3 class="font-black text-slate-900">Produksi dan penjualan</h3>
                            <p class="mb-4 mt-1 text-xs text-slate-500">Perbandingan jumlah diproduksi dan terjual dalam {{ chartProductionUnit }}.</p>
                            <LineChart :labels="chartLabels" :series="operationalSeries" :suffix="chartProductionUnit" />
                        </article>
                        <article class="rounded-2xl bg-slate-50 p-4 sm:p-5 xl:col-span-2">
                            <h3 class="font-black text-slate-900">Perkembangan tenaga kerja</h3>
                            <p class="mb-4 mt-1 text-xs text-slate-500">Jumlah tenaga kerja aktif yang tercatat pada setiap laporan.</p>
                            <LineChart :labels="chartLabels" :series="employeeSeries" suffix="orang" />
                        </article>
                    </div>
                </section>
                </template>
            </div>
        </main>

        <div v-if="editing && isEligible" class="fixed inset-0 z-[120] flex items-center justify-center bg-slate-950/55 p-4" @click.self="editing = null">
            <form class="flex max-h-[calc(100vh-2rem)] w-full max-w-4xl flex-col overflow-hidden rounded-3xl bg-white shadow-2xl" @submit.prevent="saveReport">
                <header class="flex items-start justify-between gap-5 border-b border-slate-200 px-6 py-5 sm:px-8">
                    <div>
                        <p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-700">Form laporan Pasca-Inkubasi</p>
                        <h2 class="mt-2 text-2xl font-black text-slate-900">{{ editing.name }}</h2>
                        <p class="mt-1 text-sm text-slate-500">Laporkan kondisi usaha yang terjadi selama periode ini, bukan jumlah kumulatif sejak usaha berdiri.</p>
                    </div>
                    <button type="button" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-500 hover:bg-slate-200" aria-label="Tutup form" @click="editing = null">×</button>
                </header>

                <div class="overflow-y-auto px-6 py-6 sm:px-8">
                    <div class="rounded-2xl border border-sky-200 bg-sky-50 p-4 text-sm leading-6 text-sky-950">
                        <p class="font-black">Petunjuk pengisian</p>
                        <p class="mt-1">Lima indikator angka—omzet, produksi, jumlah terjual, satuan, dan tenaga kerja—wajib dilengkapi sebelum laporan dikirim. Anda tetap dapat menyimpan data yang belum lengkap sebagai draf.</p>
                    </div>

                    <section class="mt-6">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-100 font-black text-emerald-700">1</span>
                            <div><h3 class="font-black text-slate-900">Keuangan usaha</h3><p class="text-xs text-slate-500">Nilai transaksi selama periode laporan.</p></div>
                        </div>
                        <div class="mt-4 rounded-2xl border border-slate-200 p-4 sm:p-5">
                            <label for="report-revenue" class="text-sm font-bold text-slate-800">Omzet selama periode <span class="text-rose-600">*</span></label>
                            <p class="mt-1 text-xs leading-5 text-slate-500">Jumlah pendapatan kotor dari seluruh penjualan sebelum dikurangi biaya operasional. Isi dalam Rupiah, tanpa titik atau koma pemisah ribuan.</p>
                            <div class="mt-3 flex overflow-hidden rounded-xl border border-slate-200 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500">
                                <span class="flex items-center bg-slate-50 px-4 text-sm font-black text-slate-600">Rp</span>
                                <input id="report-revenue" v-model="reportForm.revenueAmount" type="number" inputmode="numeric" min="0" step="1" placeholder="Contoh: 15000000" class="min-w-0 flex-1 border-0 focus:ring-0" />
                            </div>
                            <InputError :message="reportForm.errors.revenueAmount" />
                        </div>
                    </section>

                    <section class="mt-7">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-sky-100 font-black text-sky-700">2</span>
                            <div><h3 class="font-black text-slate-900">Produksi dan penjualan</h3><p class="text-xs text-slate-500">Gunakan satu satuan yang sama agar produksi dan penjualan dapat dibandingkan.</p></div>
                        </div>
                        <div class="mt-4 grid gap-4 rounded-2xl border border-slate-200 p-4 sm:grid-cols-2 sm:p-5">
                            <div>
                                <label for="report-production" class="text-sm font-bold text-slate-800">Jumlah diproduksi <span class="text-rose-600">*</span></label>
                                <input id="report-production" v-model="reportForm.productionQuantity" type="number" inputmode="decimal" min="0" step="0.01" placeholder="Contoh: 500" class="mt-2 w-full rounded-xl border-slate-200" />
                                <p class="mt-1 text-xs leading-5 text-slate-500">Total barang atau jasa yang dihasilkan selama periode ini.</p>
                                <InputError :message="reportForm.errors.productionQuantity" />
                            </div>
                            <div>
                                <label for="report-unit" class="text-sm font-bold text-slate-800">Satuan produksi <span class="text-rose-600">*</span></label>
                                <select id="report-unit" v-model="productionUnitPreset" class="mt-2 w-full rounded-xl border-slate-200" @change="selectProductionUnit">
                                    <option value="">Pilih satuan</option>
                                    <option v-for="option in productionUnitOptions" :key="option.value" :value="option.value">{{ option.label }}</option>
                                    <option value="custom">Lainnya / satuan khusus</option>
                                </select>
                                <input v-if="productionUnitPreset === 'custom'" v-model.trim="reportForm.productionUnit" maxlength="60" placeholder="Tulis satuan, misalnya paket" class="mt-2 w-full rounded-xl border-slate-200" />
                                <p class="mt-1 text-xs leading-5 text-slate-500">Pilih satuan yang paling sesuai dengan produk utama Anda.</p>
                                <InputError :message="reportForm.errors.productionUnit" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="report-sold" class="text-sm font-bold text-slate-800">Jumlah terjual <span class="text-rose-600">*</span></label>
                                <div class="mt-2 flex overflow-hidden rounded-xl border border-slate-200 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500">
                                    <input id="report-sold" v-model="reportForm.soldQuantity" type="number" inputmode="decimal" min="0" step="0.01" placeholder="Contoh: 420" class="min-w-0 flex-1 border-0 focus:ring-0" />
                                    <span v-if="reportForm.productionUnit" class="flex items-center bg-slate-50 px-4 text-sm font-bold text-slate-600">{{ reportForm.productionUnit }}</span>
                                </div>
                                <p class="mt-1 text-xs leading-5 text-slate-500">Total produk yang berhasil terjual pada periode ini. Satuannya otomatis mengikuti satuan produksi.</p>
                                <InputError :message="reportForm.errors.soldQuantity" />
                            </div>
                        </div>
                    </section>

                    <section class="mt-7">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-amber-100 font-black text-amber-700">3</span>
                            <div><h3 class="font-black text-slate-900">Tenaga kerja</h3><p class="text-xs text-slate-500">Kondisi tim pada akhir periode laporan.</p></div>
                        </div>
                        <div class="mt-4 rounded-2xl border border-slate-200 p-4 sm:p-5">
                            <label for="report-employees" class="text-sm font-bold text-slate-800">Jumlah tenaga kerja aktif <span class="text-rose-600">*</span></label>
                            <div class="mt-2 flex max-w-md overflow-hidden rounded-xl border border-slate-200 focus-within:border-emerald-500 focus-within:ring-1 focus-within:ring-emerald-500">
                                <input id="report-employees" v-model="reportForm.employeeCount" type="number" inputmode="numeric" min="0" step="1" placeholder="Contoh: 5" class="min-w-0 flex-1 border-0 focus:ring-0" />
                                <span class="flex items-center bg-slate-50 px-4 text-sm font-bold text-slate-600">orang</span>
                            </div>
                            <p class="mt-1 text-xs leading-5 text-slate-500">Hitung seluruh orang yang aktif bekerja, termasuk pemilik usaha apabila terlibat langsung dalam operasional.</p>
                            <InputError :message="reportForm.errors.employeeCount" />
                        </div>
                    </section>

                    <section class="mt-7">
                        <div class="flex items-center gap-3">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-violet-100 font-black text-violet-700">4</span>
                            <div><h3 class="font-black text-slate-900">Perkembangan dan pendampingan</h3><p class="text-xs text-slate-500">Jelaskan perubahan penting yang tidak terlihat dari angka.</p></div>
                        </div>
                        <div class="mt-4 grid gap-5 rounded-2xl border border-slate-200 p-4 sm:grid-cols-2 sm:p-5">
                            <div class="sm:col-span-2">
                                <label for="report-achievements" class="text-sm font-bold text-slate-800">Pencapaian utama</label>
                                <textarea id="report-achievements" v-model="reportForm.achievements" rows="3" maxlength="5000" placeholder="Contoh: memperoleh sertifikat halal, menambah reseller, atau meluncurkan produk baru." class="mt-2 w-full rounded-xl border-slate-200" />
                                <p class="mt-1 text-xs text-slate-500">Tuliskan hasil atau kemajuan paling penting pada periode ini.</p>
                                <InputError :message="reportForm.errors.achievements" />
                            </div>
                            <div>
                                <label for="report-obstacles" class="text-sm font-bold text-slate-800">Kendala yang dihadapi</label>
                                <textarea id="report-obstacles" v-model="reportForm.obstacles" rows="4" maxlength="5000" placeholder="Contoh: bahan baku sulit diperoleh atau penjualan menurun." class="mt-2 w-full rounded-xl border-slate-200" />
                                <p class="mt-1 text-xs text-slate-500">Jika tidak ada kendala, kolom ini boleh dikosongkan.</p>
                                <InputError :message="reportForm.errors.obstacles" />
                            </div>
                            <div>
                                <label for="report-assistance" class="text-sm font-bold text-slate-800">Kebutuhan pendampingan</label>
                                <textarea id="report-assistance" v-model="reportForm.assistanceNeeds" rows="4" maxlength="5000" placeholder="Contoh: bantuan pengurusan BPOM atau konsultasi pemasaran digital." class="mt-2 w-full rounded-xl border-slate-200" />
                                <p class="mt-1 text-xs text-slate-500">Sebutkan bantuan yang diharapkan dari pengelola inkubator.</p>
                                <InputError :message="reportForm.errors.assistanceNeeds" />
                            </div>
                            <div class="sm:col-span-2">
                                <label for="report-notes" class="text-sm font-bold text-slate-800">Catatan tambahan</label>
                                <textarea id="report-notes" v-model="reportForm.additionalNotes" rows="3" maxlength="5000" placeholder="Informasi lain yang perlu diketahui pengelola (opsional)." class="mt-2 w-full rounded-xl border-slate-200" />
                                <InputError :message="reportForm.errors.additionalNotes || reportForm.errors.report || reportForm.errors.period" />
                            </div>
                        </div>
                    </section>
                </div>

                <footer class="flex shrink-0 flex-wrap items-center justify-between gap-3 border-t border-slate-200 bg-white px-6 py-4 sm:px-8">
                    <p class="text-xs text-slate-500"><span class="font-black text-rose-600">*</span> Wajib dilengkapi sebelum laporan dikirim.</p>
                    <div class="flex gap-3">
                        <button type="button" class="rounded-xl px-5 py-3 text-sm font-bold text-slate-600 hover:bg-slate-100" @click="editing = null">Batal</button>
                        <button :disabled="reportForm.processing" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-black text-white disabled:opacity-50">Simpan Draf</button>
                    </div>
                </footer>
            </form>
        </div>
    </AuthenticatedLayout>
</template>
