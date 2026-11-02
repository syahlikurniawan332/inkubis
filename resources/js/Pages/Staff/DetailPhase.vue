<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import { Head, Link } from '@inertiajs/vue3';
defineProps({ program: Object, stage: Object, tenants: Array, stages: Array, documents: Array });
</script>
<template><Head :title="stage.tahapan_inkubasi" /><AuthenticatedLayout><div class="max-w-7xl mx-auto p-4 sm:p-8 space-y-6">
    <Link :href="route('staff.program', program.id)" class="text-sm font-semibold text-emerald-700">← {{ program.nama_program }}</Link>
    <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-3xl p-6 text-white"><h1 class="text-2xl font-bold">{{ stage.tahapan_inkubasi }}</h1><p class="mt-2">{{ program.nama_program }}</p></div>
    <DocumentPanel :documents="documents" :program="program" :stages="stages" :stage="stage" :tenants="tenants" manager />
</div></AuthenticatedLayout></template>
