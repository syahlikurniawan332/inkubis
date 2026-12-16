<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import { Head, Link, useForm } from '@inertiajs/vue3';
import { computed, nextTick, onMounted, ref } from 'vue';

const props = defineProps({
    tenantProfile: Object,
    tenant: Object,
    selectionSnapshot: { type: Object, default: null },
    profileCompleteness: Object,
    profileOptions: Object,
});

const profile = useForm({
    description: props.tenantProfile.description,
    brandName: props.tenantProfile.brandName,
    businessStartedYear: props.tenantProfile.businessStartedYear,
    phone: props.tenantProfile.phone,
    email: props.tenantProfile.email,
    address: props.tenantProfile.address,
    city: props.tenantProfile.city,
    cityCode: props.tenantProfile.cityCode,
    province: props.tenantProfile.province,
    provinceCode: props.tenantProfile.provinceCode,
    district: props.tenantProfile.district,
    districtCode: props.tenantProfile.districtCode,
    postalCode: props.tenantProfile.postalCode,
    legalForm: props.tenantProfile.legalForm,
    legalStatus: props.tenantProfile.legalStatus,
    nib: props.tenantProfile.nib,
    taxId: props.tenantProfile.taxId,
    certifications: [...props.tenantProfile.certifications],
    productName: props.tenantProfile.productName,
    productMarketStatus: props.tenantProfile.productMarketStatus,
    productionCapacityValue: props.tenantProfile.productionCapacityValue,
    productionCapacityUnit: props.tenantProfile.productionCapacityUnit,
    technologyUsed: props.tenantProfile.technologyUsed,
    competitiveAdvantage: props.tenantProfile.competitiveAdvantage,
    targetMarket: props.tenantProfile.targetMarket,
    marketingChannels: [...props.tenantProfile.marketingChannels],
    monthlyRevenueRange: props.tenantProfile.monthlyRevenueRange,
    employeeCount: props.tenantProfile.employeeCount,
    businessGoals: props.tenantProfile.businessGoals,
    incubationNeeds: [...props.tenantProfile.incubationNeeds],
    socialMedia: props.tenantProfile.socialMedia.map(item => ({ ...item })),
    logo: null,
});

const tabs = [
    { id: 'identity', label: 'Identitas Usaha' },
    { id: 'product', label: 'Produk & Produksi' },
    { id: 'market', label: 'Pasar & Penjualan' },
    { id: 'management', label: 'Legalitas & Target' },
];
const activeTab = ref('identity');
const photoInput = ref(null);
const logoInput = ref(null);
const products = useForm({ photos: [] });
const edit = useForm({ description: '' });
const editing = ref(null);
const removing = ref(null);
const removal = useForm({});

const hasValue = value => value !== null && value !== undefined && String(value).trim() !== '';
const section = (key, label, items) => {
    const missing = items.filter(item => !item.complete).map(item => item.label);

    return {
        key,
        label,
        complete: missing.length === 0,
        completed: items.length - missing.length,
        total: items.length,
        missing,
    };
};
const liveSections = computed(() => [
    section('identity', 'Identitas usaha', [
        { label: 'Merek usaha', complete: hasValue(profile.brandName) },
        { label: 'Tahun mulai usaha', complete: hasValue(profile.businessStartedYear) },
        { label: 'Nomor WhatsApp', complete: hasValue(profile.phone) },
        { label: 'Email bisnis', complete: hasValue(profile.email) },
        { label: 'Alamat usaha', complete: hasValue(profile.address) },
        { label: 'Kota/kabupaten', complete: hasValue(profile.city) },
        { label: 'Kecamatan', complete: hasValue(profile.district) },
        { label: 'Provinsi', complete: hasValue(profile.province) },
    ]),
    section('product', 'Produk dan produksi', [
        { label: 'Nama produk utama', complete: hasValue(profile.productName) },
        { label: 'Deskripsi usaha', complete: hasValue(profile.description) },
        { label: 'Status produk di pasar', complete: hasValue(profile.productMarketStatus) },
        { label: 'Keunggulan produk', complete: hasValue(profile.competitiveAdvantage) },
        { label: 'Kapasitas produksi', complete: hasValue(profile.productionCapacityValue) && hasValue(profile.productionCapacityUnit) },
    ]),
    section('market', 'Pasar dan penjualan', [
        { label: 'Target pasar', complete: hasValue(profile.targetMarket) },
        { label: 'Saluran pemasaran', complete: profile.marketingChannels.length > 0 },
        { label: 'Rentang omzet bulanan', complete: hasValue(profile.monthlyRevenueRange) },
    ]),
    section('management', 'Tim dan tujuan', [
        { label: 'Jumlah tenaga kerja', complete: hasValue(profile.employeeCount) },
        { label: 'Target pengembangan usaha', complete: hasValue(profile.businessGoals) },
        { label: 'Kebutuhan inkubasi', complete: profile.incubationNeeds.length > 0 },
    ]),
    section('legal', 'Legalitas usaha', [
        { label: 'Status legalitas', complete: hasValue(profile.legalStatus) },
        { label: 'NIB', complete: profile.legalStatus !== 'terbit' || hasValue(profile.nib) },
    ]),
    section('media', 'Identitas visual', [
        { label: 'Logo usaha', complete: !!profile.logo || !!props.tenantProfile.logo },
        { label: 'Foto produk', complete: props.tenantProfile.productPhotos.length > 0 },
    ]),
]);
const liveMissingCount = computed(() => liveSections.value.reduce((total, item) => total + item.missing.length, 0));
const liveTotal = computed(() => liveSections.value.reduce((total, item) => total + item.total, 0));
const liveScore = computed(() => Math.round(((liveTotal.value - liveMissingCount.value) / liveTotal.value) * 100));
const liveComplete = computed(() => liveMissingCount.value === 0);
const firstIncompleteSection = computed(() => liveSections.value.find(item => !item.complete) ?? null);
const missingFieldTargets = {
    'Merek usaha': { tab: 'identity', id: 'tenant-brand' },
    'Tahun mulai usaha': { tab: 'identity', id: 'tenant-year' },
    'Nomor WhatsApp': { tab: 'identity', id: 'tenant-phone' },
    'Email bisnis': { tab: 'identity', id: 'tenant-email' },
    'Alamat usaha': { tab: 'identity', id: 'tenant-address' },
    'Kota/kabupaten': { tab: 'identity', id: 'tenant-city' },
    'Kecamatan': { tab: 'identity', id: 'tenant-district' },
    'Provinsi': { tab: 'identity', id: 'tenant-province' },
    'Nama produk utama': { tab: 'product', id: 'tenant-product' },
    'Deskripsi usaha': { tab: 'product', id: 'tenant-description' },
    'Status produk di pasar': { tab: 'product', id: 'tenant-market-status' },
    'Keunggulan produk': { tab: 'product', id: 'tenant-advantage' },
    'Kapasitas produksi': { tab: 'product', id: 'tenant-capacity' },
    'Target pasar': { tab: 'market', id: 'tenant-market' },
    'Saluran pemasaran': { tab: 'market', id: 'tenant-marketing-channels' },
    'Rentang omzet bulanan': { tab: 'market', id: 'tenant-revenue' },
    'Jumlah tenaga kerja': { tab: 'management', id: 'tenant-employees' },
    'Target pengembangan usaha': { tab: 'management', id: 'tenant-goals' },
    'Kebutuhan inkubasi': { tab: 'management', id: 'tenant-incubation-needs' },
    'Status legalitas': { tab: 'management', id: 'tenant-legal-status' },
    'NIB': { tab: 'management', id: 'tenant-nib' },
    'Logo usaha': { tab: 'identity', id: 'tenant-logo' },
    'Foto produk': { tab: null, id: 'product-gallery' },
};
const regionOptions = ref({ provinces: [], regencies: [], districts: [], postalCodes: [] });
const regionLoading = ref('');
const regionMessage = ref('');

async function goToMissing(sectionItem, label = sectionItem?.missing?.[0]) {
    const target = missingFieldTargets[label];
    if (!target) return;

    if (target.tab) activeTab.value = target.tab;
    await nextTick();

    const element = document.getElementById(target.id);
    if (!element) return;

    element.scrollIntoView({ behavior: 'smooth', block: 'center' });
    const focusTarget = element.matches('input, select, textarea, button')
        ? element
        : element.querySelector('input, select, textarea, button');
    focusTarget?.focus({ preventScroll: true });
    element.classList.add('ring-4', 'ring-amber-200', 'ring-offset-2');
    window.setTimeout(() => element.classList.remove('ring-4', 'ring-amber-200', 'ring-offset-2'), 2200);
}

async function fetchRegionOptions(level, parent = '') {
    regionLoading.value = level;
    regionMessage.value = '';
    try {
        const url = route('tenant.regions', { level }) + (parent ? `?parent=${encodeURIComponent(parent)}` : '');
        const response = await fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' });
        const result = await response.json();
        if (!response.ok) throw new Error(result.message || 'Data wilayah tidak tersedia.');
        return result.data ?? [];
    } catch (error) {
        regionMessage.value = `${error.message || 'Data wilayah tidak tersedia.'} Muat ulang halaman untuk mencoba kembali.`;
        return [];
    } finally {
        regionLoading.value = '';
    }
}

function chooseOption(options, code) {
    return options.find(item => item.code === code);
}

function normalizeRegionName(value) {
    return String(value ?? '').toLowerCase().replace(/^(kota|kabupaten)\s+/, '').trim();
}

async function changeProvince(resetChildren = true) {
    profile.province = chooseOption(regionOptions.value.provinces, profile.provinceCode)?.name ?? '';
    if (resetChildren) {
        profile.cityCode = '';
        profile.city = '';
        profile.districtCode = '';
        profile.district = '';
        profile.postalCode = '';
    }
    regionOptions.value.regencies = profile.provinceCode ? await fetchRegionOptions('regencies', profile.provinceCode) : [];
    regionOptions.value.districts = [];
    regionOptions.value.postalCodes = [];
}

async function changeCity(resetChildren = true) {
    profile.city = chooseOption(regionOptions.value.regencies, profile.cityCode)?.name ?? '';
    if (resetChildren) {
        profile.districtCode = '';
        profile.district = '';
        profile.postalCode = '';
    }
    regionOptions.value.districts = profile.cityCode ? await fetchRegionOptions('districts', profile.cityCode) : [];
    regionOptions.value.postalCodes = [];
}

async function changeDistrict(resetPostal = true) {
    profile.district = chooseOption(regionOptions.value.districts, profile.districtCode)?.name ?? '';
    if (resetPostal) profile.postalCode = '';
    regionOptions.value.postalCodes = profile.districtCode ? await fetchRegionOptions('postal-codes', profile.districtCode) : [];
}

async function initializeRegions() {
    regionOptions.value.provinces = await fetchRegionOptions('provinces');
    if (!profile.provinceCode && profile.province) {
        profile.provinceCode = regionOptions.value.provinces.find(item => normalizeRegionName(item.name) === normalizeRegionName(profile.province))?.code ?? '';
    }
    if (!profile.provinceCode) return;
    await changeProvince(false);
    if (!profile.cityCode && profile.city) {
        profile.cityCode = regionOptions.value.regencies.find(item => normalizeRegionName(item.name) === normalizeRegionName(profile.city))?.code ?? '';
    }
    if (!profile.cityCode) return;
    await changeCity(false);
    if (!profile.districtCode && profile.district) {
        profile.districtCode = regionOptions.value.districts.find(item => normalizeRegionName(item.name) === normalizeRegionName(profile.district))?.code ?? '';
    }
    if (!profile.districtCode) return;
    await changeDistrict(false);
}

onMounted(initializeRegions);

function saveProfile() {
    if (profile.processing) return;
    profile.transform(data => ({ ...data, _method: 'patch' })).post(route('tenant.profile'), {
        forceFormData: true,
        preserveScroll: true,
        onSuccess: () => {
            profile.logo = null;
            if (logoInput.value) logoInput.value.value = '';
            profile.defaults();
        },
    });
}

function selectPhotos(event) {
    products.photos = Array.from(event.target.files).map(file => ({ file, description: '' }));
}

function addPhotos() {
    if (products.processing) return;
    products.post(route('tenant.products.store'), {
        preserveScroll: true,
        onSuccess: () => {
            products.reset();
            if (photoInput.value) photoInput.value.value = '';
        },
    });
}

function editPhoto(photo) {
    edit.clearErrors();
    editing.value = photo.id;
    edit.description = photo.description;
}

function savePhoto() {
    if (edit.processing) return;
    edit.patch(route('tenant.products.update', editing.value), { preserveScroll: true, onSuccess: () => editing.value = null });
}

function removePhoto() {
    if (removal.processing) return;
    removal.delete(route('tenant.products.destroy', removing.value.id), { preserveScroll: true, onSuccess: () => removing.value = null });
}
</script>

<template>
    <Head title="Profil Usaha" />
    <AuthenticatedLayout>
        <div class="brand-page">
            <div class="mx-auto max-w-7xl space-y-6 p-4 sm:p-8">
                <section class="brand-hero rounded-[2rem] p-6 sm:p-8">
                    <div class="flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                        <div class="flex min-w-0 items-center gap-4 sm:gap-5">
                            <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-white/20 bg-white/10 sm:h-20 sm:w-20">
                                <img v-if="tenantProfile.logo" :src="tenantProfile.logo" alt="Logo usaha" class="h-full w-full object-contain" />
                                <span v-else class="text-2xl font-black text-emerald-200">{{ tenantProfile.businessName?.charAt(0) }}</span>
                            </div>
                            <div class="min-w-0">
                                <p class="text-xs font-bold uppercase tracking-[0.22em] text-emerald-200">Profil Tenant</p>
                                <h1 class="mt-2 truncate text-2xl font-black sm:text-3xl">{{ tenantProfile.businessName }}</h1>
                                <p class="mt-2 text-sm text-emerald-100">{{ tenantProfile.productType }} · {{ tenantProfile.phase }}</p>
                            </div>
                        </div>
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="rounded-2xl border border-white/15 bg-white/10 px-5 py-3">
                                <p class="text-xs text-emerald-100">Kelengkapan profil</p>
                                <p class="mt-1 text-2xl font-black" aria-live="polite">{{ liveScore }}%</p>
                            </div>
                            <Link :href="route('tenant.dashboard')" class="rounded-xl border border-white/25 bg-white/10 px-5 py-3 text-center text-sm font-bold transition hover:bg-white/20">← Dashboard</Link>
                        </div>
                    </div>
                    <div class="mt-6 h-2 overflow-hidden rounded-full bg-white/10"><div class="h-full rounded-full bg-gradient-to-r from-amber-300 to-emerald-300 transition-all duration-300" :style="{ width: `${liveScore}%` }" /></div>
                </section>

                <details v-if="selectionSnapshot" class="rounded-3xl border border-slate-200 bg-white p-5 sm:p-6">
                    <summary class="cursor-pointer list-none">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-slate-500">Referensi terkunci</p><h2 class="mt-1 text-lg font-black text-slate-900">Data awal saat seleksi</h2></div>
                            <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-bold text-slate-600">Lihat data awal</span>
                        </div>
                        <p class="mt-2 text-sm leading-6 text-slate-500">Data ini berasal dari pendaftaran dan tidak berubah ketika Profil Usaha diperbarui.</p>
                    </summary>
                    <dl class="mt-5 grid gap-4 border-t border-slate-100 pt-5 sm:grid-cols-2 lg:grid-cols-3">
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Nama usaha</dt><dd class="mt-1 font-bold text-slate-800">{{ selectionSnapshot.businessName }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Jenis produk</dt><dd class="mt-1 font-bold text-slate-800">{{ selectionSnapshot.productType }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Diterima sebagai tenant</dt><dd class="mt-1 font-bold text-slate-800">{{ selectionSnapshot.acceptedAt || '-' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Email pendaftaran</dt><dd class="mt-1 text-sm text-slate-700">{{ selectionSnapshot.email || '-' }}</dd></div>
                        <div><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">WhatsApp saat mendaftar</dt><dd class="mt-1 text-sm text-slate-700">{{ selectionSnapshot.phone || '-' }}</dd></div>
                        <div class="sm:col-span-2 lg:col-span-3"><dt class="text-xs font-bold uppercase tracking-wide text-slate-400">Deskripsi awal</dt><dd class="mt-1 whitespace-pre-line text-sm leading-6 text-slate-700">{{ selectionSnapshot.description }}</dd></div>
                    </dl>
                </details>

                <p v-if="!tenant" class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-amber-900">Akun belum terhubung ke data usaha. Hubungi Super Admin.</p>

                <template v-else>
                    <div class="grid gap-6 md:grid-cols-[minmax(240px,300px)_minmax(0,1fr)]">
                        <aside class="space-y-4 md:sticky md:top-5 md:self-start">
                            <section class="rounded-3xl border border-slate-200 bg-white p-5">
                                <div class="flex flex-wrap items-center justify-between gap-2"><h2 class="font-black text-slate-900">Checklist profil</h2><span class="rounded-full px-2.5 py-1 text-xs font-black" :class="liveComplete ? 'bg-emerald-100 text-emerald-800' : 'bg-amber-100 text-amber-800'" aria-live="polite">{{ liveComplete ? 'Lengkap' : `${liveMissingCount} tersisa` }}</span></div>
                                <p v-if="profile.isDirty" class="mt-2 text-xs font-semibold text-amber-700">Perubahan belum disimpan</p>
                                <div v-if="!liveComplete" class="mt-4 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                                    <p class="text-xs font-black uppercase tracking-wide text-amber-800">Masih perlu dilengkapi</p>
                                    <p class="mt-1 text-sm leading-5 text-amber-950">{{ liveMissingCount }} data belum terisi. Pilih bagian di bawah untuk melihat rinciannya.</p>
                                    <button v-if="firstIncompleteSection" type="button" class="mt-3 inline-flex items-center gap-2 rounded-xl bg-amber-400 px-3.5 py-2 text-xs font-black text-amber-950 transition hover:bg-amber-300" @click="goToMissing(firstIncompleteSection)">Lengkapi sekarang <span aria-hidden="true">→</span></button>
                                </div>
                                <div class="mt-4 space-y-3">
                                    <button v-for="item in liveSections" :key="item.key" type="button" :disabled="item.complete" class="w-full rounded-2xl border p-3 text-left transition" :class="item.complete ? 'cursor-default border-emerald-100 bg-emerald-50/60' : 'border-amber-200 bg-amber-50/60 hover:border-amber-300 hover:bg-amber-50'" :aria-label="item.complete ? `${item.label} lengkap` : `Lengkapi ${item.missing.join(', ')}`" @click="goToMissing(item)">
                                        <span class="flex items-center gap-3">
                                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full text-xs font-black transition" :class="item.complete ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-800'">{{ item.complete ? '✓' : '!' }}</span>
                                            <span class="min-w-0 flex-1 text-sm font-bold text-slate-700">{{ item.label }}</span>
                                            <span class="shrink-0 text-[11px] font-bold" :class="item.complete ? 'text-emerald-700' : 'text-amber-800'">{{ item.completed }}/{{ item.total }}</span>
                                            <span v-if="!item.complete" class="text-sm font-black text-amber-700" aria-hidden="true">→</span>
                                        </span>
                                        <span v-if="!item.complete" class="mt-2 block pl-10 text-xs font-semibold leading-5 text-amber-800">Belum diisi: {{ item.missing.join(', ') }}</span>
                                    </button>
                                </div>
                            </section>
                            <section class="rounded-3xl border border-emerald-100 bg-emerald-50 p-5 text-sm leading-6 text-emerald-900">
                                <p class="font-black">Mengapa data ini diperlukan?</p>
                                <p class="mt-2">Profil ini mencatat kondisi usaha terkini untuk kebutuhan pembinaan. Data awal saat seleksi tetap disimpan terpisah sebagai referensi.</p>
                            </section>
                        </aside>

                        <form @submit.prevent="saveProfile" class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                            <div class="overflow-x-auto border-b border-slate-100 px-3 pt-3 sm:px-5">
                                <nav class="flex min-w-max gap-1" aria-label="Bagian profil usaha">
                                    <button v-for="tab in tabs" :key="tab.id" type="button" @click="activeTab = tab.id" class="rounded-t-xl px-4 py-3 text-sm font-bold transition" :class="activeTab === tab.id ? 'bg-emerald-50 text-emerald-800' : 'text-slate-500 hover:bg-slate-50 hover:text-slate-800'">{{ tab.label }}</button>
                                </nav>
                            </div>

                            <div class="p-5 sm:p-7">
                                <section v-show="activeTab === 'identity'" class="space-y-6">
                                    <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Bagian 1</p><h2 class="mt-1 text-xl font-black text-slate-900">Identitas dan kontak usaha</h2><p class="mt-2 text-sm text-slate-500">Informasi dasar yang digunakan pengelola untuk menghubungi dan mengenali usaha.</p></div>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div><label for="tenant-brand" class="block text-sm font-bold text-slate-700">Nama merek usaha</label><input id="tenant-brand" v-model="profile.brandName" maxlength="255" placeholder="Contoh: Dapoer Ummi Zee" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.brandName" /></div>
                                        <div><label for="tenant-year" class="block text-sm font-bold text-slate-700">Tahun mulai usaha</label><input id="tenant-year" v-model="profile.businessStartedYear" type="number" min="1900" :max="new Date().getFullYear()" placeholder="2023" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.businessStartedYear" /></div>
                                        <div><label for="tenant-phone" class="block text-sm font-bold text-slate-700">WhatsApp bisnis</label><input id="tenant-phone" v-model="profile.phone" type="tel" maxlength="30" placeholder="08xxxxxxxxxx" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.phone" /></div>
                                        <div><label for="tenant-email" class="block text-sm font-bold text-slate-700">Email bisnis</label><input id="tenant-email" v-model="profile.email" type="email" maxlength="255" placeholder="kontak@usaha.id" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.email" /></div>
                                    </div>
                                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 sm:p-5">
                                        <div><p class="text-sm font-black text-slate-800">Wilayah usaha</p><p class="mt-1 text-xs text-slate-500">Pilih berurutan agar data alamat konsisten.</p></div>
                                        <p v-if="regionMessage" class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-800" aria-live="polite">{{ regionMessage }}</p>

                                        <div class="mt-4 grid gap-5 sm:grid-cols-2">
                                            <div><label for="tenant-province" class="block text-sm font-bold text-slate-700">1. Provinsi</label><select id="tenant-province" v-model="profile.provinceCode" :disabled="regionLoading === 'provinces'" @change="changeProvince()" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-100"><option value="">{{ regionLoading === 'provinces' ? 'Memuat provinsi...' : 'Pilih provinsi' }}</option><option v-for="option in regionOptions.provinces" :key="option.code" :value="option.code">{{ option.name }}</option></select><InputError :message="profile.errors.province || profile.errors.provinceCode" /></div>
                                            <div><label for="tenant-city" class="block text-sm font-bold text-slate-700">2. Kabupaten/kota</label><select id="tenant-city" v-model="profile.cityCode" :disabled="!profile.provinceCode || regionLoading === 'regencies'" @change="changeCity()" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-100"><option value="">{{ regionLoading === 'regencies' ? 'Memuat kabupaten/kota...' : 'Pilih kabupaten/kota' }}</option><option v-for="option in regionOptions.regencies" :key="option.code" :value="option.code">{{ option.name }}</option></select><InputError :message="profile.errors.city || profile.errors.cityCode" /></div>
                                            <div><label for="tenant-district" class="block text-sm font-bold text-slate-700">3. Kecamatan</label><select id="tenant-district" v-model="profile.districtCode" :disabled="!profile.cityCode || regionLoading === 'districts'" @change="changeDistrict()" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-100"><option value="">{{ regionLoading === 'districts' ? 'Memuat kecamatan...' : 'Pilih kecamatan' }}</option><option v-for="option in regionOptions.districts" :key="option.code" :value="option.code">{{ option.name }}</option></select><InputError :message="profile.errors.district || profile.errors.districtCode" /></div>
                                            <div><label for="tenant-postal" class="block text-sm font-bold text-slate-700">4. Kode pos</label><select id="tenant-postal" v-model="profile.postalCode" :disabled="!profile.districtCode || regionLoading === 'postal-codes'" class="mt-2 w-full rounded-xl border-slate-200 disabled:bg-slate-100"><option value="">{{ regionLoading === 'postal-codes' ? 'Memuat kode pos...' : 'Pilih kode pos' }}</option><option v-for="option in regionOptions.postalCodes" :key="option.code" :value="option.code">{{ option.name }}</option></select><InputError :message="profile.errors.postalCode" /></div>
                                        </div>
                                    </div>
                                    <div><label for="tenant-address" class="block text-sm font-bold text-slate-700">Alamat lengkap tempat usaha/produksi</label><textarea id="tenant-address" v-model="profile.address" maxlength="1000" rows="3" placeholder="Nama jalan, nomor, desa/kelurahan, dan patokan bila diperlukan" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.address" /></div>
                                    <div class="rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-4"><label for="tenant-logo" class="block text-sm font-bold text-slate-700">Logo usaha</label><input id="tenant-logo" ref="logoInput" type="file" accept=".jpg,.jpeg,.png,.webp" @change="profile.logo = $event.target.files[0]" class="mt-3 block w-full text-sm" /><p class="mt-2 text-xs text-slate-500">JPG, PNG, atau WebP. Maksimal 5 MB.</p><InputError :message="profile.errors.logo" /></div>
                                </section>

                                <section v-show="activeTab === 'product'" class="space-y-6">
                                    <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Bagian 2</p><h2 class="mt-1 text-xl font-black text-slate-900">Produk dan kesiapan produksi</h2><p class="mt-2 text-sm text-slate-500">Menjelaskan produk utama, kesiapan pasar, kapasitas, dan nilai inovasinya.</p></div>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div><label for="tenant-product" class="block text-sm font-bold text-slate-700">Nama produk utama</label><input id="tenant-product" v-model="profile.productName" maxlength="255" placeholder="Produk unggulan usaha" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.productName" /></div>
                                        <div><label for="tenant-market-status" class="block text-sm font-bold text-slate-700">Status produk</label><select id="tenant-market-status" v-model="profile.productMarketStatus" class="mt-2 w-full rounded-xl border-slate-200"><option value="">Pilih status</option><option v-for="option in profileOptions.productMarketStatuses" :key="option.value" :value="option.value">{{ option.label }}</option></select><InputError :message="profile.errors.productMarketStatus" /></div>
                                    </div>
                                    <div><label for="tenant-description" class="block text-sm font-bold text-slate-700">Deskripsi usaha dan produk</label><textarea id="tenant-description" v-model="profile.description" required maxlength="5000" rows="4" placeholder="Jelaskan produk, bahan, proses, manfaat, dan penggunaannya" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.description" /></div>
                                    <div><label for="tenant-advantage" class="block text-sm font-bold text-slate-700">Keunggulan dibanding produk lain</label><textarea id="tenant-advantage" v-model="profile.competitiveAdvantage" maxlength="3000" rows="3" placeholder="Nilai unik, inovasi, kualitas, harga, atau keunggulan proses" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.competitiveAdvantage" /></div>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div><label for="tenant-capacity" class="block text-sm font-bold text-slate-700">Kapasitas produksi per bulan</label><input id="tenant-capacity" v-model="profile.productionCapacityValue" type="number" min="0" step="0.01" placeholder="1000" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.productionCapacityValue" /></div>
                                        <div><label for="tenant-capacity-unit" class="block text-sm font-bold text-slate-700">Satuan kapasitas</label><input id="tenant-capacity-unit" v-model="profile.productionCapacityUnit" maxlength="60" placeholder="pcs/bulan, kg/bulan" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.productionCapacityUnit" /></div>
                                    </div>
                                    <div><label for="tenant-technology" class="block text-sm font-bold text-slate-700">Teknologi/peralatan yang digunakan</label><textarea id="tenant-technology" v-model="profile.technologyUsed" maxlength="3000" rows="3" placeholder="Mesin, perangkat lunak, metode, atau proses produksi" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.technologyUsed" /></div>
                                </section>

                                <section v-show="activeTab === 'market'" class="space-y-6">
                                    <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Bagian 3</p><h2 class="mt-1 text-xl font-black text-slate-900">Pasar dan penjualan</h2><p class="mt-2 text-sm text-slate-500">Data ini menjadi dasar penetapan target pertumbuhan pasar dan omzet.</p></div>
                                    <div><label for="tenant-market" class="block text-sm font-bold text-slate-700">Target pelanggan/pasar</label><textarea id="tenant-market" v-model="profile.targetMarket" maxlength="3000" rows="3" placeholder="Contoh: keluarga muda di Kota Medan yang membutuhkan makanan praktis" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.targetMarket" /></div>
                                    <fieldset id="tenant-marketing-channels" class="scroll-mt-28 rounded-xl transition"><legend class="text-sm font-bold text-slate-700">Saluran pemasaran yang digunakan</legend><div class="mt-3 grid gap-3 sm:grid-cols-2"><label v-for="option in profileOptions.marketingChannels" :key="option.value" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 hover:border-emerald-300"><input v-model="profile.marketingChannels" type="checkbox" :value="option.value" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" />{{ option.label }}</label></div><InputError :message="profile.errors.marketingChannels" /></fieldset>
                                    <div><label for="tenant-revenue" class="block text-sm font-bold text-slate-700">Rentang omzet rata-rata per bulan</label><select id="tenant-revenue" v-model="profile.monthlyRevenueRange" class="mt-2 w-full rounded-xl border-slate-200"><option value="">Pilih rentang omzet</option><option v-for="option in profileOptions.revenueRanges" :key="option.value" :value="option.value">{{ option.label }}</option></select><p class="mt-2 text-xs text-slate-500">Rentang digunakan untuk pemetaan program; angka transaksi rinci tidak diminta di profil.</p><InputError :message="profile.errors.monthlyRevenueRange" /></div>
                                    <fieldset><legend class="text-sm font-bold text-slate-700">Media sosial dan situs</legend><div v-for="(social, index) in profile.socialMedia" :key="index" class="mt-3"><div class="flex flex-wrap gap-2"><select v-model="social.type" :aria-label="`Jenis media sosial ${index + 1}`" class="rounded-xl border-slate-200 text-sm"><option v-for="type in ['instagram','facebook','tiktok','website','x','linkedin']" :key="type">{{ type }}</option></select><input v-model="social.value" :aria-label="`Username atau alamat media sosial ${index + 1}`" placeholder="Username atau alamat situs" required maxlength="255" class="min-w-0 flex-1 rounded-xl border-slate-200 text-sm" /><button type="button" @click="profile.socialMedia.splice(index, 1)" class="rounded-xl px-3 text-sm font-bold text-red-700 hover:bg-red-50">Hapus</button></div><InputError :message="profile.errors[`socialMedia.${index}.value`] || profile.errors[`socialMedia.${index}.type`]" /></div><button v-if="profile.socialMedia.length < 10" type="button" @click="profile.socialMedia.push({ type: 'instagram', value: '' })" class="mt-3 text-sm font-bold text-emerald-700">+ Tambah media sosial</button><InputError :message="profile.errors.socialMedia" /></fieldset>
                                </section>

                                <section v-show="activeTab === 'management'" class="space-y-6">
                                    <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Bagian 4</p><h2 class="mt-1 text-xl font-black text-slate-900">Legalitas, tim, dan target inkubasi</h2><p class="mt-2 text-sm text-slate-500">Membantu pengelola merencanakan fasilitasi legalitas dan pendampingan.</p></div>
                                    <div class="grid gap-5 sm:grid-cols-2">
                                        <div><label for="tenant-legal-status" class="block text-sm font-bold text-slate-700">Status legalitas</label><select id="tenant-legal-status" v-model="profile.legalStatus" class="mt-2 w-full rounded-xl border-slate-200"><option value="">Pilih status</option><option v-for="option in profileOptions.legalStatuses" :key="option.value" :value="option.value">{{ option.label }}</option></select><InputError :message="profile.errors.legalStatus" /></div>
                                        <div><label for="tenant-legal-form" class="block text-sm font-bold text-slate-700">Bentuk usaha</label><select id="tenant-legal-form" v-model="profile.legalForm" class="mt-2 w-full rounded-xl border-slate-200"><option value="">Pilih bentuk usaha</option><option v-for="option in profileOptions.legalForms" :key="option" :value="option">{{ option }}</option></select><InputError :message="profile.errors.legalForm" /></div>
                                        <div><label for="tenant-nib" class="block text-sm font-bold text-slate-700">NIB</label><input id="tenant-nib" v-model="profile.nib" inputmode="numeric" maxlength="13" placeholder="13 digit NIB" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.nib" /></div>
                                        <div><label for="tenant-tax" class="block text-sm font-bold text-slate-700">NPWP (opsional)</label><input id="tenant-tax" v-model="profile.taxId" maxlength="32" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.taxId" /></div>
                                        <div><label for="tenant-employees" class="block text-sm font-bold text-slate-700">Jumlah tenaga kerja aktif</label><input id="tenant-employees" v-model="profile.employeeCount" type="number" min="0" max="100000" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.employeeCount" /></div>
                                    </div>
                                    <fieldset><legend class="text-sm font-bold text-slate-700">Perizinan/sertifikasi yang sudah dimiliki</legend><div class="mt-3 grid gap-3 sm:grid-cols-2"><label v-for="option in profileOptions.certifications" :key="option.value" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 hover:border-emerald-300"><input v-model="profile.certifications" type="checkbox" :value="option.value" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" />{{ option.label }}</label></div><InputError :message="profile.errors.certifications" /></fieldset>
                                    <div><label for="tenant-goals" class="block text-sm font-bold text-slate-700">Target usaha selama mengikuti inkubasi</label><textarea id="tenant-goals" v-model="profile.businessGoals" maxlength="5000" rows="3" placeholder="Tuliskan hasil yang ingin dicapai dalam 6–12 bulan" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="profile.errors.businessGoals" /></div>
                                    <fieldset id="tenant-incubation-needs" class="scroll-mt-28 rounded-xl transition"><legend class="text-sm font-bold text-slate-700">Kebutuhan pendampingan utama</legend><div class="mt-3 grid gap-3 sm:grid-cols-2"><label v-for="option in profileOptions.incubationNeeds" :key="option.value" class="flex cursor-pointer items-center gap-3 rounded-xl border border-slate-200 px-4 py-3 text-sm text-slate-700 hover:border-emerald-300"><input v-model="profile.incubationNeeds" type="checkbox" :value="option.value" class="rounded border-slate-300 text-emerald-700 focus:ring-emerald-600" />{{ option.label }}</label></div><InputError :message="profile.errors.incubationNeeds" /></fieldset>
                                </section>
                            </div>

                            <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-5 py-4 sm:flex-row sm:items-center sm:justify-between sm:px-7">
                                <p class="text-xs text-slate-500">Anda dapat menyimpan data meskipun belum seluruhnya lengkap.</p>
                                <button :disabled="profile.processing" class="rounded-xl bg-emerald-700 px-6 py-3 text-sm font-black text-white shadow-lg shadow-emerald-100 transition hover:bg-emerald-800 disabled:opacity-50">{{ profile.processing ? 'Menyimpan...' : 'Simpan Profil Usaha' }}</button>
                            </div>
                        </form>
                    </div>

                    <section class="overflow-hidden rounded-3xl border border-blue-100 bg-gradient-to-br from-blue-50 to-white p-5 sm:p-7">
                        <div class="grid gap-6 lg:grid-cols-[minmax(0,1fr)_auto] lg:items-center">
                            <div>
                                <div class="flex items-center gap-3">
                                    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-2xl bg-blue-100 text-blue-700">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 21h10a2 2 0 002-2V9l-6-6H7a2 2 0 00-2 2v14a2 2 0 002 2z" /></svg>
                                    </span>
                                    <div><p class="text-xs font-bold uppercase tracking-[0.18em] text-blue-700">Opsional sesuai kebutuhan program</p><h2 class="mt-1 text-xl font-black text-slate-900">Dokumen pendukung usaha</h2></div>
                                </div>
                                <p class="mt-4 max-w-3xl text-sm leading-6 text-slate-600">Proposal atau business plan versi terbaru (bila diminta), NIB, izin/sertifikat produk, laporan keuangan usaha, dan katalog produk dapat diunggah melalui menu dokumen. Dokumen tidak dihitung sebagai kelengkapan profil sampai pengelola menetapkannya sebagai persyaratan program.</p>
                                <p class="mt-3 text-xs leading-5 text-slate-500"><strong>Jaga privasi:</strong> jangan unggah KTP, kartu keluarga, rekening pribadi, atau dokumen pribadi lain kecuali diminta secara resmi dan dijelaskan tujuannya oleh pengelola.</p>
                            </div>
                            <Link :href="`${route('tenant.dashboard')}#dokumen-inkubasi`" class="inline-flex w-full items-center justify-center rounded-xl bg-blue-700 px-5 py-3 text-sm font-black text-white shadow-sm transition hover:bg-blue-800 lg:w-auto">Kelola Dokumen</Link>
                        </div>
                    </section>

                    <section id="product-gallery" tabindex="-1" class="scroll-mt-28 rounded-3xl border border-slate-200 bg-white p-5 transition sm:p-7">
                        <div class="flex flex-col gap-2 sm:flex-row sm:items-end sm:justify-between"><div><p class="text-xs font-bold uppercase tracking-[0.18em] text-emerald-700">Galeri produk</p><h2 class="mt-1 text-xl font-black text-slate-900">Foto Produk</h2></div><p class="text-sm text-slate-500">Maksimal 20 foto per usaha</p></div>
                        <p v-if="!tenantProfile.productPhotos.length" class="mt-5 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-8 text-center text-sm text-slate-500">Belum ada foto produk. Tambahkan minimal satu foto agar profil lengkap.</p>
                        <div class="mt-5 grid gap-5 sm:grid-cols-2 lg:grid-cols-3"><article v-for="photo in tenantProfile.productPhotos" :key="photo.id" class="overflow-hidden rounded-2xl border border-slate-200 bg-white"><img :src="photo.url" :alt="photo.description || 'Foto produk'" class="h-52 w-full bg-slate-50 object-contain" /><div class="p-4"><form v-if="editing === photo.id" @submit.prevent="savePhoto" class="space-y-2"><label :for="`photo-${photo.id}`" class="text-sm font-bold">Deskripsi foto</label><textarea :id="`photo-${photo.id}`" v-model="edit.description" maxlength="1000" class="w-full rounded-xl border-slate-200 text-sm" /><InputError :message="edit.errors.description" /><div class="flex gap-3 text-sm"><button :disabled="edit.processing" class="font-bold text-emerald-700">{{ edit.processing ? 'Menyimpan...' : 'Simpan' }}</button><button type="button" :disabled="edit.processing" @click="editing = null">Batal</button></div></form><template v-else><p class="min-h-10 text-sm leading-5 text-slate-600">{{ photo.description || 'Belum ada deskripsi.' }}</p><div class="mt-3 flex gap-4 text-sm"><button @click="editPhoto(photo)" class="font-bold text-emerald-700">Ubah</button><button @click="removal.clearErrors(); removing = photo" class="font-bold text-red-700">Hapus</button></div></template></div></article></div>
                        <form @submit.prevent="addPhotos" class="mt-6 space-y-3 rounded-2xl border border-dashed border-slate-300 bg-slate-50 p-5"><label for="product-photos" class="block text-sm font-black text-slate-800">Tambah foto produk</label><input id="product-photos" ref="photoInput" type="file" multiple required accept=".jpg,.jpeg,.png,.webp" @change="selectPhotos" class="block w-full text-sm" /><p class="text-xs text-slate-500">Maksimal 10 foto sekali unggah dan 5 MB per foto.</p><InputError :message="products.errors.photos" /><div v-for="(photo, index) in products.photos" :key="index" class="space-y-1"><label :for="`new-photo-${index}`" class="text-xs text-slate-600">{{ photo.file.name }}</label><input :id="`new-photo-${index}`" v-model="photo.description" maxlength="1000" placeholder="Deskripsi foto (opsional)" class="w-full rounded-xl border-slate-200 text-sm" /><InputError :message="products.errors[`photos.${index}.file`] || products.errors[`photos.${index}.description`]" /></div><button :disabled="products.processing || !products.photos.length" class="rounded-xl bg-slate-900 px-5 py-3 text-sm font-black text-white disabled:opacity-50">{{ products.processing ? 'Mengunggah...' : 'Simpan Foto Produk' }}</button></form>
                    </section>
                </template>
            </div>
        </div>
    </AuthenticatedLayout>
    <ConfirmDialog :show="!!removing" title="Hapus foto produk?" message="Foto ini akan dihapus dari profil usaha dan penyimpanan." action="Hapus Foto" :processing="removal.processing" @close="removing = null" @confirm="removePhoto"><InputError :message="removal.errors.photo" /></ConfirmDialog>
</template>
