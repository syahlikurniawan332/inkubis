<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ tenantProfile: Object, tenant: Object, documents: Array, stages: Array });
</script>
<template>
    <Head title="Dashboard Tenant" />
    <AuthenticatedLayout>
        <div class="max-w-7xl mx-auto p-4 sm:p-8 space-y-6">
            <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-3xl p-6 sm:p-8 text-white flex flex-wrap justify-between gap-4">
                <div><h1 class="text-2xl font-bold">{{ tenantProfile.businessName }}</h1><p class="mt-2">{{ tenantProfile.name }} · {{ tenantProfile.productType }}</p><p class="text-sm mt-1">{{ tenantProfile.phase }}</p></div>
                <Link :href="route('tenant.profile')" class="self-center rounded-xl bg-white/20 border border-white/30 px-5 py-3 text-sm font-bold">Profil Usaha</Link>
            </div>
            <p v-if="!tenant" class="bg-amber-50 text-amber-800 rounded-xl p-4">Akun belum terhubung ke data usaha. Hubungi admin.</p>
            <DocumentPanel v-else :documents="documents" :program="tenant.inkubis" :stages="stages" :tenant="tenant" />
        </div>
    </AuthenticatedLayout>
</template>
