<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    user: Object,
    programs: Array,
    totals: Object,
    pendingDocuments: Array,
    tenantProgress: Array,
});

const search = ref('');
const stageFilter = ref('');
const filteredPrograms = computed(() => props.programs.filter(program => {
    const text = `${program.nama_program} ${program.stage?.tahapan_inkubasi || ''}`.toLowerCase();
    return text.includes(search.value.toLowerCase()) && (!stageFilter.value || program.stage?.tahapan_inkubasi === stageFilter.value);
}));
const stages = computed(() => [...new Set(props.programs.map(program => program.stage?.tahapan_inkubasi).filter(Boolean))]);
const stats = computed(() => [
    { label: 'Program ditugaskan', value: props.totals.programs, hint: 'Ruang kerja aktif', color: 'bg-indigo-50 text-indigo-700' },
    { label: 'Tenant didampingi', value: props.totals.tenants, hint: 'Seluruh program', color: 'bg-sky-50 text-sky-700' },
    { label: 'Menunggu validasi', value: props.totals.pendingDocuments, hint: 'Dokumen perlu diperiksa', color: 'bg-amber-50 text-amber-700' },
    { label: 'Laporan KPI', value: props.totals.pendingReports, hint: 'Menunggu validasi', color: 'bg-violet-50 text-violet-700' },
    { label: 'Pendampingan bulan ini', value: props.totals.mentoringThisMonth, hint: 'Catatan tersimpan', color: 'bg-emerald-50 text-emerald-700' },
]);
const stageClass = stage => ({
    'Pra-Kewirausahaan': 'bg-amber-50 text-amber-700',
    'Pra-Inkubasi': 'bg-blue-50 text-blue-700',
    'Masa-Inkubasi': 'bg-emerald-50 text-emerald-700',
    'Pasca-Inkubasi': 'bg-violet-50 text-violet-700',
}[stage] || 'bg-slate-100 text-slate-600');
</script>

<template>
    <Head title="Dashboard Staf" />
    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-800 to-teal-600 text-white shadow-xl">
                    <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_auto] lg:items-end">
                        <div class="max-w-2xl">
                            <p class="text-xs font-black uppercase tracking-[0.2em] text-emerald-200">Ruang kerja pendampingan</p>
                            <h1 class="mt-2 text-2xl font-black sm:text-3xl">Selamat datang, {{ user.name }}</h1>
                            <p class="mt-3 text-sm leading-6 text-emerald-100">Pantau profil tenant, dokumentasikan pendampingan, dan selesaikan validasi dokumen dari program yang ditugaskan kepada Anda.</p>
                        </div>
                        <div class="rounded-2xl border border-white/15 bg-white/10 px-5 py-4 backdrop-blur-sm">
                            <p class="text-xs font-bold uppercase tracking-wide text-emerald-100">Prioritas hari ini</p>
                            <p class="mt-1 text-2xl font-black">{{ totals.pendingDocuments + totals.pendingReports }} item</p>
                            <p class="text-xs text-emerald-100">dokumen dan laporan menunggu pemeriksaan</p>
                        </div>
                    </div>
                </section>

                <section class="grid grid-cols-2 gap-3 lg:grid-cols-5" aria-label="Ringkasan pekerjaan">
                    <article v-for="stat in stats" :key="stat.label" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm sm:p-5">
                        <div class="inline-flex h-9 min-w-9 items-center justify-center rounded-xl px-2 text-lg font-black" :class="stat.color">{{ stat.value }}</div>
                        <h2 class="mt-3 text-sm font-black text-slate-800">{{ stat.label }}</h2>
                        <p class="mt-1 text-xs text-slate-500">{{ stat.hint }}</p>
                    </article>
                </section>

                <section v-if="!programs.length" class="rounded-3xl border border-dashed border-amber-300 bg-amber-50 p-8 text-center">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-amber-100 text-2xl text-amber-700">!</div>
                    <h2 class="mt-4 text-lg font-black text-amber-950">Belum ada program yang ditugaskan</h2>
                    <p class="mx-auto mt-2 max-w-xl text-sm leading-6 text-amber-800">Hubungi Admin untuk menambahkan Anda sebagai staf pendamping pada program. Setelah ditugaskan, program dan tenant akan tampil otomatis di sini.</p>
                </section>

                <div v-else class="grid gap-6 xl:grid-cols-[1.35fr_0.85fr]">
                    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5 sm:p-6">
                            <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
                                <div><p class="text-xs font-black uppercase tracking-[0.16em] text-emerald-700">Penugasan aktif</p><h2 class="mt-1 text-xl font-black text-slate-900">Program Anda</h2></div>
                                <div class="flex w-full gap-2 sm:w-auto">
                                    <select v-model="stageFilter" aria-label="Filter tahapan" class="min-w-0 rounded-xl border-slate-200 text-sm"><option value="">Semua tahap</option><option v-for="stage in stages" :key="stage">{{ stage }}</option></select>
                                    <input v-model="search" type="search" placeholder="Cari program" class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm sm:w-48" />
                                </div>
                            </div>
                        </div>
                        <div class="divide-y divide-slate-100">
                            <article v-for="program in filteredPrograms" :key="program.id" class="grid gap-4 p-5 transition hover:bg-slate-50/70 sm:grid-cols-[1fr_auto] sm:items-center sm:p-6">
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2"><h3 class="font-black text-slate-900">{{ program.nama_program }}</h3><span class="rounded-full px-2.5 py-1 text-xs font-bold" :class="stageClass(program.stage?.tahapan_inkubasi)">{{ program.stage?.tahapan_inkubasi || 'Tahap belum ditentukan' }}</span></div>
                                    <div class="mt-3 flex flex-wrap gap-4 text-xs text-slate-500"><span><strong class="text-slate-700">{{ program.tenants_count }}</strong> tenant</span><span><strong class="text-slate-700">{{ program.documents_count }}</strong> dokumen</span><span :class="program.pending_documents_count ? 'text-amber-700' : 'text-emerald-700'"><strong>{{ program.pending_documents_count }}</strong> dokumen menunggu</span><span :class="program.pending_progress_reports_count ? 'text-violet-700' : 'text-emerald-700'"><strong>{{ program.pending_progress_reports_count }}</strong> laporan KPI</span></div>
                                </div>
                                <Link :href="route('staff.program', program.id)" class="inline-flex items-center justify-center rounded-xl bg-emerald-700 px-4 py-2.5 text-sm font-black text-white transition hover:bg-emerald-800">Buka ruang kerja →</Link>
                            </article>
                            <p v-if="!filteredPrograms.length" class="p-8 text-center text-sm text-slate-500">Tidak ada program yang cocok dengan pencarian.</p>
                        </div>
                    </section>

                    <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                        <div class="border-b border-slate-100 p-5 sm:p-6"><p class="text-xs font-black uppercase tracking-[0.16em] text-amber-700">Antrean pemeriksaan</p><h2 class="mt-1 text-xl font-black text-slate-900">Dokumen terbaru</h2></div>
                        <div v-if="pendingDocuments.length" class="divide-y divide-slate-100">
                            <Link v-for="doc in pendingDocuments" :key="doc.id" :href="route('staff.detail-phase', { program: doc.program_id, stage: doc.stage_id })" class="block p-5 transition hover:bg-amber-50/50">
                                <div class="flex items-start justify-between gap-3"><div class="min-w-0"><p class="truncate text-sm font-black text-slate-800">{{ doc.title }}</p><p class="mt-1 truncate text-xs text-slate-500">{{ doc.uploader }} · {{ doc.program }}</p></div><span class="shrink-0 rounded-full bg-amber-50 px-2 py-1 text-[10px] font-black text-amber-700">PERIKSA</span></div>
                                <p class="mt-2 text-xs text-slate-400">{{ doc.stage }} · {{ doc.date }}</p>
                            </Link>
                        </div>
                        <div v-else class="p-8 text-center"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-emerald-50 text-xl text-emerald-700">✓</div><p class="mt-3 text-sm font-black text-slate-800">Tidak ada antrean</p><p class="mt-1 text-xs text-slate-500">Semua dokumen sudah diperiksa.</p></div>
                    </section>
                </div>

                <section v-if="tenantProgress.length" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5 sm:p-6"><p class="text-xs font-black uppercase tracking-[0.16em] text-sky-700">Perlu ditindaklanjuti</p><h2 class="mt-1 text-xl font-black text-slate-900">Kelengkapan profil tenant</h2><p class="mt-1 text-sm text-slate-500">Tenant dengan persentase terendah ditampilkan lebih dahulu.</p></div>
                    <div class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
                        <Link v-for="tenant in tenantProgress" :key="tenant.id" :href="route('staff.detail-tenant', { program: tenant.program_id, tenant: tenant.id })" class="rounded-2xl border border-slate-200 p-4 transition hover:border-sky-300 hover:shadow-sm">
                            <div class="flex items-center justify-between gap-3"><p class="truncate font-black text-slate-800">{{ tenant.name }}</p><span class="text-sm font-black" :class="tenant.score === 100 ? 'text-emerald-700' : 'text-amber-700'">{{ tenant.score }}%</span></div>
                            <p class="mt-1 truncate text-xs text-slate-500">{{ tenant.program }}</p>
                            <div class="mt-3 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" :class="tenant.score === 100 ? 'bg-emerald-500' : 'bg-amber-400'" :style="{ width: `${tenant.score}%` }"></div></div>
                            <p class="mt-2 text-xs text-slate-500">{{ tenant.missing_count }} data belum lengkap</p>
                        </Link>
                    </div>
                </section>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
