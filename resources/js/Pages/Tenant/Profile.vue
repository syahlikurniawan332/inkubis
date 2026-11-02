<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
const props = defineProps({ tenantProfile: Object, tenant: Object });
const profile = useForm({ description: props.tenantProfile.description, phone: props.tenantProfile.phone, email: props.tenantProfile.email, address: props.tenantProfile.address, socialMedia: props.tenantProfile.socialMedia.map(item => ({ ...item })), logo: null });
const photoInput = ref(null);
const logoInput = ref(null);
const products = useForm({ photos: [] });
const edit = useForm({ description: '' });
const editing = ref(null);
const removing = ref(null);
const removal = useForm({});
function saveProfile() {
    if (profile.processing) return;
    profile.transform(data => ({ ...data, _method: 'patch' })).post(route('tenant.profile'), { forceFormData: true, preserveScroll: true, onSuccess: () => { profile.logo = null; if (logoInput.value) logoInput.value.value = ''; } });
}
function selectPhotos(event) { products.photos = Array.from(event.target.files).map(file => ({ file, description: '' })); }
function addPhotos() { if (products.processing) return; products.post(route('tenant.products.store'), { preserveScroll: true, onSuccess: () => { products.reset(); if (photoInput.value) photoInput.value.value = ''; } }); }
function editPhoto(photo) { edit.clearErrors(); editing.value = photo.id; edit.description = photo.description; }
function savePhoto() { if (edit.processing) return; edit.patch(route('tenant.products.update', editing.value), { preserveScroll: true, onSuccess: () => editing.value = null }); }
function removePhoto() { if (removal.processing) return; removal.delete(route('tenant.products.destroy', removing.value.id), { preserveScroll: true, onSuccess: () => removing.value = null }); }
</script>
<template>
    <Head title="Profil Usaha" />
    <AuthenticatedLayout><div class="max-w-6xl mx-auto p-4 sm:p-8 space-y-6">
        <div class="bg-gradient-to-r from-emerald-600 to-teal-600 rounded-3xl p-6 sm:p-8 text-white flex flex-wrap justify-between gap-4"><div><h1 class="text-2xl font-bold">Profil Usaha</h1><p class="mt-2">{{ tenantProfile.businessName }}</p></div><Link :href="route('tenant.dashboard')" class="self-center rounded-xl border border-white/30 bg-white/20 px-5 py-3 text-sm font-bold">← Dashboard Tenant</Link></div>
        <p v-if="!tenant" class="rounded-xl bg-amber-50 text-amber-800 p-4">Akun belum terhubung ke data usaha. Hubungi admin.</p>
        <template v-else>
            <div class="grid lg:grid-cols-3 gap-6">
                <aside class="bg-white border rounded-3xl p-6 space-y-4 self-start"><img v-if="tenantProfile.logo" :src="tenantProfile.logo" alt="Logo usaha" class="w-28 h-28 rounded-2xl object-contain border" /><h2 class="font-bold text-lg">{{ tenantProfile.businessName }}</h2><p class="text-sm text-slate-600">{{ tenantProfile.name }}</p><p class="text-sm text-slate-600">{{ tenantProfile.productType }}</p><p class="text-sm text-emerald-800">{{ tenantProfile.phase }}</p><p class="text-xs text-slate-500">Nama usaha, kategori, program, dan tahap dikelola pengelola. Hubungi pengelola jika perlu diperbaiki.</p><Link :href="route('profile.edit')" class="inline-block text-sm font-semibold text-emerald-700">Ubah nama akun, email login, atau password →</Link></aside>
                <form @submit.prevent="saveProfile" class="lg:col-span-2 rounded-3xl border bg-white p-6 space-y-4">
                    <h2 class="text-lg font-bold">Informasi Usaha</h2>
                    <div><label for="tenant-phone" class="block text-sm font-semibold mb-1">Nomor telepon / WhatsApp</label><input id="tenant-phone" v-model="profile.phone" type="tel" maxlength="30" class="w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.phone" /></div>
                    <div><label for="tenant-email" class="block text-sm font-semibold mb-1">Email bisnis</label><input id="tenant-email" v-model="profile.email" type="email" maxlength="255" class="w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.email" /></div>
                    <div><label for="tenant-address" class="block text-sm font-semibold mb-1">Alamat usaha</label><textarea id="tenant-address" v-model="profile.address" maxlength="1000" rows="2" class="w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.address" /></div>
                    <div><label for="tenant-description" class="block text-sm font-semibold mb-1">Deskripsi usaha</label><textarea id="tenant-description" v-model="profile.description" required maxlength="5000" rows="4" class="w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.description" /></div>
                    <fieldset><legend class="text-sm font-semibold mb-2">Media sosial</legend><div v-for="(social, index) in profile.socialMedia" :key="index" class="mb-3"><div class="flex flex-wrap gap-2"><select v-model="social.type" :aria-label="`Jenis media sosial ${index+1}`" class="rounded-xl border-slate-200 text-sm"><option v-for="type in ['instagram','facebook','tiktok','website','x','linkedin']" :key="type">{{ type }}</option></select><input v-model="social.value" :aria-label="`Username atau alamat media sosial ${index+1}`" placeholder="Username atau alamat situs" required maxlength="255" class="flex-1 min-w-0 rounded-xl border-slate-200 text-sm" /><button type="button" @click="profile.socialMedia.splice(index, 1)" class="text-sm text-red-700">Hapus</button></div><InputError :message="profile.errors[`socialMedia.${index}.value`] || profile.errors[`socialMedia.${index}.type`]" /></div><button v-if="profile.socialMedia.length < 10" type="button" @click="profile.socialMedia.push({ type: 'instagram', value: '' })" class="text-sm font-semibold text-emerald-700">+ Tambah Media Sosial</button><InputError :message="profile.errors.socialMedia" /></fieldset>
                    <div><label for="tenant-logo" class="block text-sm font-semibold mb-1">Ganti logo</label><input id="tenant-logo" ref="logoInput" type="file" accept=".jpg,.jpeg,.png,.webp" @change="profile.logo = $event.target.files[0]" class="block w-full text-sm" /><p class="text-xs text-slate-500 mt-1">JPG, PNG, atau WebP. Maksimal 5 MB.</p><InputError :message="profile.errors.logo" /></div>
                    <button :disabled="profile.processing" class="rounded-xl bg-emerald-700 text-white px-5 py-3 text-sm font-bold disabled:opacity-50">{{ profile.processing ? 'Menyimpan...' : 'Simpan Profil Usaha' }}</button>
                </form>
            </div>
            <section class="rounded-3xl bg-white border p-6 space-y-5"><h2 class="text-lg font-bold">Foto Produk</h2><p v-if="!tenantProfile.productPhotos.length" class="text-sm text-slate-500">Belum ada foto produk.</p>
                <div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5"><article v-for="photo in tenantProfile.productPhotos" :key="photo.id" class="rounded-2xl border p-3"><img :src="photo.url" :alt="photo.description || 'Foto produk'" class="h-48 w-full object-contain rounded-xl bg-slate-50" /><form v-if="editing === photo.id" @submit.prevent="savePhoto" class="mt-3 space-y-2"><label :for="`photo-${photo.id}`" class="text-sm">Deskripsi foto</label><textarea :id="`photo-${photo.id}`" v-model="edit.description" maxlength="1000" class="w-full rounded-xl border-slate-200 text-sm" /><InputError :message="edit.errors.description" /><div class="flex gap-3 text-sm"><button :disabled="edit.processing" class="font-bold text-emerald-700">{{ edit.processing ? 'Menyimpan...' : 'Simpan' }}</button><button type="button" :disabled="edit.processing" @click="editing = null">Batal</button></div></form><template v-else><p class="text-sm text-slate-600 mt-3 break-words">{{ photo.description || 'Belum ada deskripsi.' }}</p><div class="flex gap-4 mt-3 text-sm"><button @click="editPhoto(photo)" class="font-semibold text-emerald-700">Ubah Deskripsi</button><button @click="removal.clearErrors(); removing = photo" class="text-red-700">Hapus Foto</button></div></template></article></div>
                <form @submit.prevent="addPhotos" class="border-t pt-5 space-y-3"><label for="product-photos" class="block text-sm font-semibold">Tambah foto produk</label><input id="product-photos" ref="photoInput" type="file" multiple required accept=".jpg,.jpeg,.png,.webp" @change="selectPhotos" class="block w-full text-sm" /><p class="text-xs text-slate-500">Maksimal 10 foto sekali unggah, 5 MB per foto, dan total 20 foto per usaha.</p><InputError :message="products.errors.photos" /><div v-for="(photo, index) in products.photos" :key="index" class="space-y-1"><label :for="`new-photo-${index}`" class="text-xs text-slate-600">{{ photo.file.name }}</label><input :id="`new-photo-${index}`" v-model="photo.description" maxlength="1000" placeholder="Deskripsi foto (opsional)" class="w-full rounded-xl border-slate-200 text-sm" /><InputError :message="products.errors[`photos.${index}.file`] || products.errors[`photos.${index}.description`]" /></div><button :disabled="products.processing || !products.photos.length" class="rounded-xl bg-emerald-700 px-5 py-3 text-sm font-bold text-white disabled:opacity-50">{{ products.processing ? 'Mengunggah...' : 'Simpan Foto Produk' }}</button></form>
            </section>
        </template>
    </div></AuthenticatedLayout>
    <ConfirmDialog :show="!!removing" title="Hapus foto produk?" message="Foto ini akan dihapus dari profil usaha dan penyimpanan." action="Hapus Foto" :processing="removal.processing" @close="removing = null" @confirm="removePhoto"><InputError :message="removal.errors.photo" /></ConfirmDialog>
</template>
