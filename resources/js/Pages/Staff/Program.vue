<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import { Head, Link } from '@inertiajs/vue3';
import { ref } from 'vue';
defineProps({ program: Object, tenants: Array, stages: Array, documents: Array });
const activeTab = ref('stages');
</script>
<template>
    <Head :title="program.nama_program" />
    <AuthenticatedLayout><div class="max-w-7xl mx-auto p-4 sm:p-8 space-y-6">
        <Link :href="route('staff.dashboard')" class="text-sm font-semibold text-emerald-700">← Daftar Program</Link>
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-3xl p-6 sm:p-8 text-white"><h1 class="text-2xl font-bold">{{ program.nama_program }}</h1><p class="mt-2">{{ program.deskripsi }}</p><p class="mt-2 text-sm">Tahap program: {{ program.stage?.tahapan_inkubasi }}</p></div>
        <nav aria-label="Bagian program" class="flex gap-2 flex-wrap"><button v-for="tab in [{id:'stages',label:'Tahap'}, {id:'tenants',label:'Tenant'}, {id:'documents',label:'Dokumen'}]" :key="tab.id" @click="activeTab = tab.id" :aria-current="activeTab === tab.id ? 'page' : undefined" class="px-5 py-2 rounded-xl font-semibold text-sm" :class="activeTab === tab.id ? 'bg-emerald-700 text-white' : 'bg-white text-slate-700 border'">{{ tab.label }}</button></nav>
        <section v-if="activeTab === 'stages'" class="rounded-3xl bg-white border divide-y"><Link v-for="stage in stages" :key="stage.id" :href="route('staff.detail-phase', { program: program.id, stage: stage.id })" class="flex justify-between p-5 font-semibold text-slate-700">{{ stage.tahapan_inkubasi }}<span class="text-emerald-700">Buka tahap →</span></Link></section>
        <section v-else-if="activeTab === 'tenants'" class="rounded-3xl bg-white border divide-y"><p v-if="!tenants.length" class="p-6 text-slate-500">Belum ada tenant pada program ini.</p><Link v-for="tenant in tenants" :key="tenant.id" :href="route('staff.detail-tenant', { program: program.id, tenant: tenant.id })" class="flex justify-between p-5 gap-4"><div><p class="font-bold text-slate-800">{{ tenant.nama_tenant }}</p><p class="text-sm text-slate-500">{{ tenant.user?.name }} · {{ tenant.jenis_produk }}</p></div><span class="text-emerald-700 text-sm font-semibold">Lihat tenant →</span></Link></section>
        <DocumentPanel v-else :documents="documents" :program="program" :stages="stages" :tenants="tenants" manager />
    </div></AuthenticatedLayout>
</template>
