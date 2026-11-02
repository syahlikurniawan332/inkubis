<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DocumentPanel from '@/Components/DocumentPanel.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
const props = defineProps({ program: Object, tenant: Object, tenants: Array, stages: Array, documents: Array });
const form = useForm({ nama_tenant: props.tenant.nama_tenant, jenis_produk: props.tenant.jenis_produk });
</script>
<template><Head :title="tenant.nama_tenant" /><AuthenticatedLayout><div class="max-w-7xl mx-auto p-4 sm:p-8 space-y-6">
    <Link :href="route('staff.program', program.id)" class="text-sm font-semibold text-emerald-700">← {{ program.nama_program }}</Link>
    <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-3xl p-6 text-white"><h1 class="text-2xl font-bold">{{ tenant.nama_tenant }}</h1><p class="mt-2">{{ tenant.user?.name }} · {{ program.nama_program }}</p></div>
    <section class="rounded-3xl bg-white border p-6 space-y-4"><h2 class="font-bold text-lg">Identitas Usaha</h2>
        <form @submit.prevent="form.patch(route('staff.tenant.update', { program: program.id, tenant: tenant.id }), { preserveScroll: true })" class="grid sm:grid-cols-2 gap-4">
            <div><label for="business-name" class="block text-sm font-semibold mb-1">Nama usaha</label><input id="business-name" v-model="form.nama_tenant" required maxlength="255" class="w-full rounded-xl border-slate-200" /><InputError :message="form.errors.nama_tenant" /></div>
            <div><label for="product-type" class="block text-sm font-semibold mb-1">Kategori produk</label><select id="product-type" v-model="form.jenis_produk" required class="w-full rounded-xl border-slate-200"><option v-for="type in ['Makanan & Minuman','Teknologi/IT','Kriya/Fashion','Jasa Kreatif']" :key="type">{{ type }}</option></select><InputError :message="form.errors.jenis_produk" /></div>
            <button :disabled="form.processing" class="justify-self-start rounded-xl bg-emerald-700 px-5 py-2 text-sm text-white disabled:opacity-50">{{ form.processing ? 'Menyimpan...' : 'Simpan Identitas' }}</button>
        </form>
        <div class="text-sm text-slate-600 space-y-2"><p>{{ tenant.deskripsi }}</p><p>Email: {{ tenant.email || 'Belum diisi' }}</p><p>Telepon: {{ tenant.phone || 'Belum diisi' }}</p><p>Alamat: {{ tenant.address || 'Belum diisi' }}</p></div>
    </section>
    <DocumentPanel :documents="documents" :program="program" :stages="stages" :tenant="tenant" :tenants="tenants" manager />
</div></AuthenticatedLayout></template>
