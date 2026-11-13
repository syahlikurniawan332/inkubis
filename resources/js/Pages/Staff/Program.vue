<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import { Head, Link } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({ program: Object, tenants: Array, stages: Array, documents: Array });
const activeTab = ref('tenants');
const tenantSearch = ref('');
const filteredTenants = computed(() => props.tenants.filter(tenant => `${tenant.nama_tenant} ${tenant.user?.name || ''} ${tenant.jenis_produk || ''}`.toLowerCase().includes(tenantSearch.value.toLowerCase())));
const pendingDocuments = computed(() => props.documents.filter(document => !document.validated).length);
const averageCompleteness = computed(() => props.tenants.length ? Math.round(props.tenants.reduce((total, tenant) => total + (tenant.profile_completeness?.score || 0), 0) / props.tenants.length) : 0);
const tabs = computed(() => [
    { id: 'tenants', label: 'Tenant', count: props.tenants.length },
    { id: 'documents', label: 'Dokumen', count: props.documents.length },
    { id: 'stages', label: 'Tahapan', count: props.stages.length },
]);
</script>

<template>
    <Head :title="program.nama_program" />
    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <Link :href="route('staff.dashboard')" class="inline-flex items-center gap-2 text-sm font-bold text-emerald-700 hover:text-emerald-900">← Kembali ke dashboard</Link>

                <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-emerald-950 via-emerald-800 to-teal-600 text-white shadow-xl">
                    <div class="grid gap-6 p-6 sm:p-8 lg:grid-cols-[1fr_auto] lg:items-end">
                        <div class="max-w-3xl">
                            <p class="text-xs font-black uppercase tracking-[0.18em] text-emerald-200">Ruang kerja program</p>
                            <h1 class="mt-2 text-2xl font-black sm:text-3xl">{{ program.nama_program }}</h1>
                            <p class="mt-3 text-sm leading-6 text-emerald-100">{{ program.deskripsi }}</p>
                            <span class="mt-4 inline-flex rounded-full border border-white/20 bg-white/10 px-3 py-1 text-xs font-bold">{{ program.stage?.tahapan_inkubasi }}</span>
                        </div>
                        <div class="grid grid-cols-3 gap-2">
                            <div class="rounded-xl bg-white/10 p-3 text-center"><p class="text-xl font-black">{{ tenants.length }}</p><p class="text-[10px] uppercase text-emerald-100">Tenant</p></div>
                            <div class="rounded-xl bg-white/10 p-3 text-center"><p class="text-xl font-black">{{ averageCompleteness }}%</p><p class="text-[10px] uppercase text-emerald-100">Profil</p></div>
                            <div class="rounded-xl bg-white/10 p-3 text-center"><p class="text-xl font-black">{{ pendingDocuments }}</p><p class="text-[10px] uppercase text-emerald-100">Antrean</p></div>
                        </div>
                    </div>
                    <div class="border-t border-white/10 px-6 py-4 sm:px-8"><Link :href="route('staff.selection.index', program.id)" class="inline-flex rounded-xl bg-white px-4 py-2.5 text-sm font-black text-emerald-900">Buka tugas penilaian calon tenant →</Link></div>
                </section>

                <nav aria-label="Bagian program" class="flex max-w-full gap-1 overflow-x-auto rounded-2xl border border-slate-200 bg-white p-2 shadow-sm">
                    <button v-for="tab in tabs" :key="tab.id" type="button" @click="activeTab = tab.id" class="flex shrink-0 items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-black transition" :class="activeTab === tab.id ? 'bg-emerald-700 text-white' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800'">
                        {{ tab.label }} <span class="rounded-full px-2 py-0.5 text-xs" :class="activeTab === tab.id ? 'bg-white/15' : 'bg-slate-100'">{{ tab.count }}</span>
                    </button>
                </nav>

                <section v-if="activeTab === 'tenants'" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div><p class="text-xs font-black uppercase tracking-[0.16em] text-sky-700">Pendampingan usaha</p><h2 class="mt-1 text-xl font-black text-slate-900">Daftar tenant</h2></div>
                        <input v-model="tenantSearch" type="search" placeholder="Cari tenant, pemilik, atau klaster" class="w-full rounded-xl border-slate-200 text-sm sm:w-80" />
                    </div>
                    <div v-if="filteredTenants.length" class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-3 sm:p-6">
                        <Link v-for="tenant in filteredTenants" :key="tenant.id" :href="route('staff.detail-tenant', { program: program.id, tenant: tenant.id })" class="group rounded-2xl border border-slate-200 p-4 transition hover:-translate-y-0.5 hover:border-emerald-300 hover:shadow-md">
                            <div class="flex items-start justify-between gap-3"><div class="min-w-0"><h3 class="truncate font-black text-slate-900">{{ tenant.nama_tenant }}</h3><p class="mt-1 truncate text-xs text-slate-500">{{ tenant.user?.name }} · {{ tenant.jenis_produk }}</p></div><span class="shrink-0 text-sm font-black" :class="tenant.profile_completeness?.score === 100 ? 'text-emerald-700' : 'text-amber-700'">{{ tenant.profile_completeness?.score || 0 }}%</span></div>
                            <div class="mt-4 h-2 overflow-hidden rounded-full bg-slate-100"><div class="h-full rounded-full" :class="tenant.profile_completeness?.score === 100 ? 'bg-emerald-500' : 'bg-amber-400'" :style="{ width: `${tenant.profile_completeness?.score || 0}%` }"></div></div>
                            <div class="mt-3 flex items-center justify-between text-xs"><span class="text-slate-500">{{ tenant.profile_completeness?.missingCount || 0 }} data belum lengkap</span><span class="font-black text-emerald-700 group-hover:underline">Buka tenant →</span></div>
                        </Link>
                    </div>
                    <div v-else class="p-10 text-center"><p class="font-black text-slate-800">{{ tenants.length ? 'Tenant tidak ditemukan' : 'Belum ada tenant' }}</p><p class="mt-1 text-sm text-slate-500">{{ tenants.length ? 'Coba gunakan kata kunci lain.' : 'Tenant yang diterima Admin akan tampil di sini.' }}</p></div>
                </section>

                <DocumentPanel v-else-if="activeTab === 'documents'" :documents="documents" :program="program" :stages="stages" :tenants="tenants" manager />

                <section v-else class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="border-b border-slate-100 p-5 sm:p-6"><p class="text-xs font-black uppercase tracking-[0.16em] text-violet-700">Perjalanan program</p><h2 class="mt-1 text-xl font-black text-slate-900">Tahapan inkubasi</h2></div>
                    <div class="grid gap-3 p-5 sm:grid-cols-2 lg:grid-cols-4 sm:p-6">
                        <Link v-for="(stage, index) in stages" :key="stage.id" :href="route('staff.detail-phase', { program: program.id, stage: stage.id })" class="group rounded-2xl border border-slate-200 p-5 transition hover:border-emerald-300 hover:shadow-sm">
                            <span class="flex h-9 w-9 items-center justify-center rounded-xl bg-emerald-50 text-sm font-black text-emerald-700">{{ index + 1 }}</span>
                            <h3 class="mt-4 font-black text-slate-800">{{ stage.tahapan_inkubasi }}</h3>
                            <p class="mt-3 text-xs font-bold text-emerald-700 group-hover:underline">Buka dokumen tahap →</p>
                        </Link>
                    </div>
                </section>
            </div>
        </main>
    </AuthenticatedLayout>
</template>
