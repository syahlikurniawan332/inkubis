<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import ProfileCompletionPrompt from '@/Components/ProfileCompletionPrompt.vue';
import { Head, Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    tenantProfile: Object,
    tenant: Object,
    selectionSnapshot: { type: Object, default: null },
    documents: Array,
    stages: Array,
    profileCompleteness: Object,
    learningOverview: {
        type: Object,
        default: () => ({ materialCount: 0, activeTestCount: 0, inactiveTestCount: 0 }),
    },
});

const page = usePage();
const incompleteSections = computed(() => props.profileCompleteness?.sections?.filter(section => !section.complete) ?? []);
const visibleIncompleteSections = computed(() => incompleteSections.value.slice(0, 3));
const remainingIncompleteSections = computed(() => Math.max(0, incompleteSections.value.length - visibleIncompleteSections.value.length));
const currentStageIndex = computed(() => props.stages.findIndex(stage => stage.id === (props.tenant?.tahapan_inkubasi_id ?? props.tenant?.inkubis?.tahapan_inkubasi_id)));
const learningStageSlug = computed(() => page.props.auth.learningStageSlug ?? 'inkubasi');
</script>

<template>
    <Head title="Dashboard Tenant" />
    <AuthenticatedLayout>
        <main class="brand-page min-h-screen">
            <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-6 lg:p-8">
                <section class="brand-hero rounded-[2rem] p-6 sm:p-8">
                    <div class="absolute -right-12 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl" />
                    <div class="absolute -bottom-20 left-1/3 h-52 w-52 rounded-full bg-teal-300/10 blur-2xl" />
                    <div class="relative grid gap-6 lg:grid-cols-[minmax(0,1fr)_280px] lg:items-center">
                        <div class="min-w-0">
                            <p class="brand-kicker text-xs">Masa Inkubasi</p>
                            <h1 class="mt-3 text-3xl font-black tracking-tight text-white sm:text-4xl">{{ tenantProfile.businessName }}</h1>
                            <p class="mt-3 max-w-2xl text-sm leading-6 text-brand-100 sm:text-base">{{ tenantProfile.productType }} · {{ tenantProfile.phase }}</p>
                            <p class="mt-5 max-w-2xl text-sm leading-6 text-white/80">Kelola profil usaha, ikuti materi pembinaan, dan simpan dokumen program Anda dari satu halaman.</p>
                        </div>

                        <div v-if="tenant" class="rounded-2xl border border-white/20 bg-white/10 p-5 backdrop-blur">
                            <div class="flex items-end justify-between gap-4"><span class="text-sm font-semibold text-brand-100">Kelengkapan profil</span><strong class="text-3xl font-black text-white">{{ profileCompleteness.score }}%</strong></div>
                            <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-emerald-950/30"><div class="h-full rounded-full bg-amber-300 transition-all" :style="{ width: `${profileCompleteness.score}%` }" /></div>
                            <p class="mt-3 text-xs leading-5 text-brand-100">{{ profileCompleteness.complete ? 'Profil usaha sudah lengkap.' : `${profileCompleteness.missingCount} data masih perlu dilengkapi.` }}</p>
                        </div>
                    </div>
                </section>

                <p v-if="!tenant" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">Akun belum terhubung ke data usaha. Hubungi Super Admin.</p>

                <template v-else>
                    <section aria-labelledby="fokus-dashboard">
                        <div class="mb-4"><p class="brand-section-kicker">Akses utama</p><h2 id="fokus-dashboard" class="mt-1 text-xl font-black text-slate-900">Fokus Anda saat ini</h2></div>
                        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                            <Link :href="route('tenant.profile')" class="brand-card brand-card-interactive group flex items-center gap-4 rounded-3xl p-5">
                                <span class="brand-icon-tile h-12 w-12 shrink-0 rounded-2xl"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-3-3v6m7 5H5a2 2 0 01-2-2V6a2 2 0 012-2h4l2 2h8a2 2 0 012 2v10a2 2 0 01-2 2z" /></svg></span>
                                <span class="min-w-0 flex-1"><span class="block font-black text-slate-900">Profil usaha</span><span class="mt-1 block text-sm leading-5 text-slate-500">Data usaha terkini; data awal seleksi tetap tersimpan.</span></span><span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-600">→</span>
                            </Link>
                            <Link :href="route('learning.show', learningStageSlug)" class="brand-card brand-card-interactive group flex items-center gap-4 rounded-3xl p-5">
                                <span class="brand-icon-tile h-12 w-12 shrink-0 rounded-2xl"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg></span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2"><span class="font-black text-slate-900">Materi pembinaan</span><span class="rounded-full px-2 py-0.5 text-[10px] font-black" :class="learningOverview.activeTestCount ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-600'">{{ learningOverview.activeTestCount ? `${learningOverview.activeTestCount} tes aktif` : 'Tes nonaktif' }}</span></span>
                                    <span class="mt-1 block text-sm leading-5 text-slate-500">{{ learningOverview.materialCount }} materi · {{ learningOverview.inactiveTestCount }} tes belum aktif.</span>
                                </span><span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-600">→</span>
                            </Link>
                            <a href="#dokumen-inkubasi" class="brand-card brand-card-interactive group flex items-center gap-4 rounded-3xl p-5">
                                <span class="brand-icon-tile h-12 w-12 shrink-0 rounded-2xl"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9l-6-6H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg></span>
                                <span class="min-w-0 flex-1"><span class="block font-black text-slate-900">Dokumen inkubasi</span><span class="mt-1 block text-sm leading-5 text-slate-500">Tugas dan dokumen program.</span></span><span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-600">↓</span>
                            </a>
                            <Link :href="route('tenant.post-incubation.index')" class="brand-card brand-card-interactive group flex items-center gap-4 rounded-3xl p-5">
                                <span class="brand-icon-tile h-12 w-12 shrink-0 rounded-2xl"><svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17v-6m4 6V7m4 10v-3M5 21h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg></span>
                                <span class="min-w-0 flex-1">
                                    <span class="flex flex-wrap items-center gap-2"><span class="font-black text-slate-900">Laporan Pasca-Inkubasi</span><span v-if="tenantProfile.phase !== 'Pasca-Inkubasi'" class="rounded-full bg-slate-100 px-2 py-0.5 text-[10px] font-black text-slate-500">Terkunci</span></span>
                                    <span class="mt-1 block text-sm leading-5 text-slate-500">{{ tenantProfile.phase === 'Pasca-Inkubasi' ? 'Isi laporan dan lihat grafik perkembangan usaha.' : 'Wadah laporan tersedia setelah masuk tahap Pasca-Inkubasi.' }}</span>
                                </span><span class="text-xl text-slate-300 transition group-hover:translate-x-1 group-hover:text-emerald-600">{{ tenantProfile.phase === 'Pasca-Inkubasi' ? '→' : '🔒' }}</span>
                            </Link>
                        </div>
                    </section>

                    <section v-if="!profileCompleteness.complete" class="rounded-3xl border border-amber-200 bg-gradient-to-r from-amber-50 to-white p-5 sm:p-6">
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                            <div class="min-w-0"><p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Profil perlu dilengkapi</p><h2 class="mt-1 text-xl font-black text-slate-900">Lengkapi data utama usaha</h2><p class="mt-2 text-sm text-slate-600">Data yang lengkap membantu tim inkubator menyiapkan pembinaan yang sesuai.</p></div>
                            <Link :href="route('tenant.profile')" class="shrink-0 rounded-xl bg-amber-500 px-5 py-3 text-center text-sm font-bold text-amber-950 transition hover:bg-amber-400">Lengkapi profil</Link>
                        </div>
                        <div class="mt-5 grid gap-3 sm:grid-cols-3">
                            <div v-for="section in visibleIncompleteSections" :key="section.key" class="rounded-2xl border border-amber-100 bg-white p-4"><div class="flex items-start justify-between gap-3"><p class="font-bold text-slate-800">{{ section.label }}</p><span class="rounded-full bg-amber-100 px-2 py-1 text-[10px] font-black text-amber-800">{{ section.completed }}/{{ section.total }}</span></div><p class="mt-2 line-clamp-1 text-xs text-slate-500">{{ section.missing.join(', ') }}</p></div>
                        </div>
                        <p v-if="remainingIncompleteSections" class="mt-3 text-xs font-semibold text-amber-800">Dan {{ remainingIncompleteSections }} bagian lainnya dapat dilengkapi melalui Profil Usaha.</p>
                    </section>

                    <section class="brand-card rounded-3xl p-5 sm:p-6">
                        <div class="mb-5"><p class="brand-section-kicker">Perjalanan program</p><h2 class="mt-1 text-xl font-black text-slate-900">Tahapan inkubasi</h2></div>
                        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            <div v-for="(stage, index) in stages" :key="stage.id" class="rounded-2xl border p-4" :class="index === currentStageIndex ? 'border-emerald-300 bg-emerald-50' : index < currentStageIndex ? 'border-slate-200 bg-slate-50' : 'border-slate-100 bg-white'">
                                <div class="flex items-center gap-3"><span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full text-xs font-black" :class="index <= currentStageIndex ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-500'">{{ index + 1 }}</span><p class="text-sm font-black text-slate-800">{{ stage.tahapan_inkubasi }}</p></div>
                                <p class="mt-3 line-clamp-2 text-xs leading-5 text-slate-500">{{ stage.deskripsi }}</p>
                                <span v-if="index === currentStageIndex" class="mt-3 inline-flex rounded-full bg-emerald-700 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white">Tahap saat ini</span>
                            </div>
                        </div>
                    </section>

                    <section id="dokumen-inkubasi" class="scroll-mt-6">
                        <DocumentPanel :documents="documents" :program="tenant.inkubis" :stages="stages" :tenant="tenant" :stage="tenant.stage" />
                    </section>
                </template>
            </div>
        </main>
        <ProfileCompletionPrompt v-if="tenant && profileCompleteness" :tenant-id="tenant.id" :profile-completeness="profileCompleteness" />
    </AuthenticatedLayout>
</template>
