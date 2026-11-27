<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import ProfileCompletionPrompt from '@/Components/ProfileCompletionPrompt.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    tenantProfile: Object,
    tenant: Object,
    documents: Array,
    stages: Array,
    profileCompleteness: Object,
});

const incompleteSections = computed(() => props.profileCompleteness?.sections?.filter(section => !section.complete) ?? []);
const currentStageIndex = computed(() => props.stages.findIndex(stage => stage.id === props.tenant?.inkubis?.tahapan_inkubasi_id));
</script>

<template>
    <Head title="Dashboard Tenant" />
    <AuthenticatedLayout>
        <div class="brand-page">
            <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
                <section class="brand-hero rounded-[2rem] p-6 sm:p-9">
                    <div class="absolute -right-12 -top-20 h-64 w-64 rounded-full bg-white/10 blur-2xl" />
                    <div class="absolute -bottom-20 left-1/3 h-52 w-52 rounded-full bg-teal-300/10 blur-2xl" />
                    <div class="relative grid gap-7 lg:grid-cols-[1fr_auto] lg:items-center">
                        <div>
                            <p class="brand-kicker text-xs">Dashboard Tenant</p>
                            <h1 class="mt-3 text-3xl font-black tracking-tight sm:text-4xl">{{ tenantProfile.businessName }}</h1>
                            <p class="mt-3 max-w-2xl text-sm leading-6 text-brand-100 sm:text-base">{{ tenantProfile.productType }} · {{ tenantProfile.phase }}</p>
                            <div class="mt-6 flex flex-wrap gap-3">
                                <Link :href="route('tenant.profile')" class="rounded-xl bg-white px-5 py-3 text-sm font-bold text-brand-950 shadow-sm transition hover:bg-brand-50">Kelola Profil Usaha</Link>
                                <Link :href="route('learning.show', 'pra-inkubasi')" class="rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/20">Buka Materi Inkubasi</Link>
                                <Link :href="route('tenant.progress.index')" class="rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/20">Laporan Perkembangan</Link>
                                <Link :href="route('tenant.evaluations.index')" class="rounded-xl border border-white/30 bg-white/10 px-5 py-3 text-sm font-bold text-white transition hover:bg-white/20">Evaluasi Usaha</Link>
                            </div>
                        </div>
                        <div v-if="tenant" class="w-full rounded-3xl border border-white/20 bg-white/10 p-5 backdrop-blur sm:w-64">
                            <div class="flex items-end justify-between">
                                <span class="text-sm font-semibold text-brand-100">Kesiapan profil</span>
                                <strong class="text-3xl font-black">{{ profileCompleteness.score }}%</strong>
                            </div>
                            <div class="mt-4 h-2.5 overflow-hidden rounded-full bg-emerald-950/30">
                                <div class="h-full rounded-full bg-amber-300 transition-all" :style="{ width: `${profileCompleteness.score}%` }" />
                            </div>
                            <p class="mt-3 text-xs leading-5 text-brand-100">{{ profileCompleteness.complete ? 'Profil siap digunakan untuk pemetaan dan evaluasi.' : `${profileCompleteness.missingCount} data masih perlu dilengkapi.` }}</p>
                        </div>
                    </div>
                </section>

                <p v-if="!tenant" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">Akun belum terhubung ke data usaha. Hubungi Super Admin.</p>

                <template v-else>
                    <section v-if="!profileCompleteness.complete" class="rounded-3xl border border-amber-200 bg-gradient-to-r from-amber-50 to-white p-5 sm:p-6">
                        <div class="flex flex-col gap-5 lg:flex-row lg:items-center lg:justify-between">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">Profil perlu dilengkapi</p>
                                <h2 class="mt-1 text-xl font-black text-slate-900">Bantu tim inkubator memahami kebutuhan usaha Anda</h2>
                                <p class="mt-2 text-sm text-slate-600">Lengkapi bagian berikut agar rekomendasi pendampingan lebih tepat.</p>
                            </div>
                            <Link :href="route('tenant.profile')" class="shrink-0 rounded-xl bg-amber-500 px-5 py-3 text-center text-sm font-bold text-amber-950 transition hover:bg-amber-400">Lengkapi Sekarang</Link>
                        </div>
                        <div class="mt-5 grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                            <div v-for="section in incompleteSections" :key="section.key" class="rounded-2xl border border-amber-100 bg-white p-4">
                                <div class="flex items-start justify-between gap-3"><p class="font-bold text-slate-800">{{ section.label }}</p><span class="rounded-full bg-amber-100 px-2 py-1 text-[10px] font-black text-amber-800">{{ section.completed }}/{{ section.total }}</span></div>
                                <p class="mt-2 line-clamp-2 text-xs leading-5 text-slate-500">{{ section.missing.join(', ') }}</p>
                            </div>
                        </div>
                    </section>

                    <section class="grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                        <Link :href="route('tenant.profile')" class="brand-card brand-card-interactive group rounded-3xl p-5">
                            <div class="brand-icon-tile h-11 w-11 rounded-2xl"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-3-3v6m7 5H5a2 2 0 01-2-2V6a2 2 0 012-2h4l2 2h8a2 2 0 012 2v10a2 2 0 01-2 2z" /></svg></div>
                            <h3 class="mt-4 font-black text-slate-900">Profil dan produk</h3><p class="mt-2 text-sm leading-6 text-slate-500">Perbarui data usaha, legalitas, pasar, logo, dan foto produk.</p>
                        </Link>
                        <Link :href="route('learning.show', 'inkubasi')" class="brand-card brand-card-interactive group rounded-3xl p-5">
                            <div class="brand-icon-tile h-11 w-11 rounded-2xl"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg></div>
                            <h3 class="mt-4 font-black text-slate-900">Materi pembinaan</h3><p class="mt-2 text-sm leading-6 text-slate-500">Akses pembelajaran bisnis, legalitas, pemasaran, dan keuangan.</p>
                        </Link>
                        <a href="#dokumen-inkubasi" class="brand-card brand-card-interactive group rounded-3xl p-5">
                            <div class="brand-icon-tile h-11 w-11 rounded-2xl"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9l-6-6H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg></div>
                            <h3 class="mt-4 font-black text-slate-900">Dokumen inkubasi</h3><p class="mt-2 text-sm leading-6 text-slate-500">Unggah tugas dan lihat dokumen yang dibagikan pengelola.</p>
                        </a>
                        <Link :href="route('tenant.evaluations.index')" class="brand-card brand-card-interactive group rounded-3xl p-5">
                            <div class="brand-icon-tile h-11 w-11 rounded-2xl"><svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6M5 4h14a2 2 0 012 2v14H3V6a2 2 0 012-2z" /></svg></div>
                            <h3 class="mt-4 font-black text-slate-900">Evaluasi usaha</h3><p class="mt-2 text-sm leading-6 text-slate-500">Lengkapi instrumen evaluasi resmi dan bukti pendukung per bagian.</p>
                        </Link>
                    </section>

                    <section class="brand-card rounded-3xl p-5 sm:p-6">
                        <div class="mb-6"><p class="brand-section-kicker">Perjalanan program</p><h2 class="mt-1 text-xl font-black text-slate-900">Tahapan inkubasi</h2></div>
                        <div class="grid gap-3 md:grid-cols-4">
                            <div v-for="(stage, index) in stages" :key="stage.id" class="relative rounded-2xl border p-4" :class="index === currentStageIndex ? 'border-emerald-300 bg-emerald-50' : index < currentStageIndex ? 'border-slate-200 bg-slate-50' : 'border-slate-100 bg-white'">
                                <div class="flex items-center gap-3"><span class="flex h-8 w-8 items-center justify-center rounded-full text-xs font-black" :class="index <= currentStageIndex ? 'bg-emerald-700 text-white' : 'bg-slate-100 text-slate-500'">{{ index + 1 }}</span><p class="text-sm font-black text-slate-800">{{ stage.tahapan_inkubasi }}</p></div>
                                <p class="mt-3 text-xs leading-5 text-slate-500">{{ stage.deskripsi }}</p>
                                <span v-if="index === currentStageIndex" class="mt-3 inline-flex rounded-full bg-emerald-700 px-2.5 py-1 text-[10px] font-bold uppercase tracking-wide text-white">Tahap saat ini</span>
                            </div>
                        </div>
                    </section>

                    <section id="dokumen-inkubasi" class="scroll-mt-6">
                        <DocumentPanel :documents="documents" :program="tenant.inkubis" :stages="stages" :tenant="tenant" />
                    </section>
                </template>
            </div>
        </div>
        <ProfileCompletionPrompt v-if="tenant && profileCompleteness" :tenant-id="tenant.id" :profile-completeness="profileCompleteness" />
    </AuthenticatedLayout>
</template>
