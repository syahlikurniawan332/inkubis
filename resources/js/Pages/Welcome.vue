<script setup>
import { Head, Link, router, usePage } from "@inertiajs/vue3";
import { ref, onMounted, onUnmounted, computed } from "vue";

const isDropdownOpen = ref(false);
const isRegistrationPanelOpen = ref(false);
const openRegistrationPanel = () => {
    isDropdownOpen.value = false;
    isRegistrationPanelOpen.value = true;
    document.body.style.overflow = 'hidden';
};
const closeRegistrationPanel = () => {
    isRegistrationPanelOpen.value = false;
    document.body.style.overflow = '';
};
const handleEscape = (event) => {
    if (event.key === 'Escape' && isRegistrationPanelOpen.value) closeRegistrationPanel();
};
const logout = () => {
    router.post(route("logout"));
};

const props = defineProps({
    canLogin: Boolean,
    canRegister: Boolean,
    programOpen: Object,
    myRegistrations: { type: Array, default: () => [] },
    learningStages: { type: Array, default: () => [] },
});

const page = usePage();
const canViewLearning = computed(() => page.props.auth.user?.role !== 'user');
const alreadyApplied = computed(() => props.myRegistrations.some(item => item.jadwal_pendaftaran_id === props.programOpen?.id));
const currentRegistration = computed(() => props.myRegistrations.find(item => item.jadwal_pendaftaran_id === props.programOpen?.id));
const registrationLabel = computed(() => {
    if (!page.props.auth.user) {
        return props.canRegister ? 'Buat Akun & Daftar' : 'Masuk untuk Mendaftar';
    }

    if (page.props.auth.user.role !== 'user') return 'Buka Dashboard';
    return alreadyApplied.value ? 'Lihat Status Pendaftaran' : 'Daftar Sekarang';
});
const registrationTarget = computed(() => {
    if (!page.props.auth.user) {
        return props.canRegister ? route('register') : route('login');
    }

    if (page.props.auth.user.role !== 'user') return route('dashboard');
    if (alreadyApplied.value) return route('applications.show', currentRegistration.value.id);
    return props.programOpen ? route('form-pendaftaran', props.programOpen.id) : '#company-profile';
});

const registrationStatusLabel = (status) => ({
    in_review: 'Dalam seleksi',
    awaiting_final: 'Menunggu penetapan',
    accepted: 'Diterima',
    rejected: 'Ditolak',
}[status] || status);

const registrationStatusClass = (status) => ({
    in_review: 'bg-sky-50 text-sky-700 ring-sky-200 dark:bg-sky-950/70 dark:text-sky-200 dark:ring-sky-800',
    awaiting_final: 'bg-amber-50 text-amber-700 ring-amber-200 dark:bg-amber-950/70 dark:text-amber-200 dark:ring-amber-800',
    accepted: 'bg-emerald-50 text-emerald-700 ring-emerald-200 dark:bg-emerald-950/70 dark:text-emerald-200 dark:ring-emerald-800',
    rejected: 'bg-red-50 text-red-700 ring-red-200 dark:bg-red-950/70 dark:text-red-200 dark:ring-red-800',
}[status] || 'bg-slate-50 text-slate-700 ring-slate-200 dark:bg-slate-800 dark:text-slate-200 dark:ring-slate-700');

const registrationStageLabel = (stage) => ({
    documents: 'Kelengkapan berkas',
    interview: 'Wawancara',
    field_validation: 'Validasi usaha',
    final_decision: 'Penetapan tenant',
}[stage] || stage);

const stageIcons = {
    'pra-inkubasi': 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
    inkubasi: 'M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z',
    'pasca-inkubasi': 'M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z',
};
const stages = computed(() => props.learningStages.map(stage => ({
    ...stage,
    title: stage.slug === 'inkubasi' ? 'Masa Inkubasi' : stage.name,
    icon: stageIcons[stage.slug],
})));

const benefits = ref([
    {
        title: "Mentoring Bisnis",
        description:
            "Dapatkan pendampingan dari para ahli industri dan praktisi bisnis berpengalaman.",
        icon: "M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z",
    },
    {
        title: "Fasilitas Produksi",
        description:
            "Akses ke fasilitas produksi, laboratorium, dan peralatan modern untuk pengembangan produk.",
        icon: "M19.428 15.428a2 2 0 00-1.022-.547l-2.387-.477a6 6 0 00-3.86.517l-.318.158a6 6 0 01-3.86.517L6.05 15.21a2 2 0 00-1.806.547M8 4h8l-1 1v5.172a2 2 0 00.586 1.414l5 5c1.26 1.26.367 3.414-1.415 3.414H4.828c-1.782 0-2.674-2.154-1.414-3.414l5-5A2 2 0 009 10.172V5L8 4z",
    },
    {
        title: "Pelatihan Intensif",
        description:
            "Program pelatihan komprehensif mencakup manajemen bisnis, pemasaran, dan teknis produksi.",
        icon: "M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253",
    },
    {
        title: "Akses Permodalan",
        description:
            "Bantuan akses ke investor, crowdfunding, dan program pembiayaan untuk pengembangan usaha.",
        icon: "M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z",
    },
    {
        title: "Networking Industri",
        description:
            "Koneksi dengan pelaku industri, supplier, distributor, dan calon mitra bisnis potensial.",
        icon: "M21 12a9 9 0 01-9 9m9-9a9 9 0 00-9-9m9 9H3m9 9a9 9 0 01-9-9m9 9c1.657 0 3-4.03 3-9s-1.343-9-3-9m0 18c-1.657 0-3-4.03-3-9s1.343-9 3-9m-9 9a9 9 0 019-9",
    },
    {
        title: "Sertifikasi & Legalitas",
        description:
            "Bantuan proses sertifikasi produk, izin edar, dan legalitas usaha.",
        icon: "M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z",
    },
]);

const tenants = ref([
    {
        id: 1,
        name: "Rempahara / Bakulan Mbak Ning",
        kategori: "Minuman",
        product: "Jahe Kunyit Asam Sirih",
        owner: "Ningrum Utami Pangat",
        address:
            "Jalan Purnawirawan, Desa Medan Estate, Kec. Percut Sei Tuan, Kab. Deli Serdang",
        phone: "0852-6147-0705",
        image: "/images/tenant/logo-rempahara.png", // Sesuaikan path jika ada logo
        produkImage: "/images/tenant/produk-rempahara.jpg", // Menggunakan 1 gambar utama saja
    },
    {
        id: 2,
        name: "AL - KUBRA",
        kategori: "Minuman",
        product: "Sirup Kasturi Citrusia",
        owner: "Cut Vera Julina",
        address:
            "Jl. Beringin 6 No.25 A, Kel. Helvetia, Kec. Medan Helvetia, Kota Medan",
        phone: "0813-6002-3803",
        image: "/images/tenant/logo-alkubra.png",
        produkImage: "/images/tenant/produk-alkubra.jpg",
    },
    {
        id: 3,
        name: "Hawais Cake",
        kategori: "Makanan",
        product: "Bolu Nenas",
        owner: "Zulaiha Rangkuti",
        address: "Gg. Al-Banjari, Amplas, Kec. Medan Amplas, Kota Medan",
        phone: "0853-5898-5155",
        image: "/images/tenant/logo-hawais.png",
        produkImage: "/images/tenant/produk-hawais.jpg",
    },
    {
        id: 4,
        name: "Cosmic Foodies",
        kategori: "Makanan",
        product: "Choux Au Craquellin",
        owner: "Cut Raqiqha Az Zahra",
        address:
            "Jln. Suka Sabar No.13B STM, Kel. Suka Maju, Kec. Medan Johor, Kota Medan",
        phone: "0853-5898-5155",
        image: "/images/tenant/logo-cosmic.png",
        produkImage: "/images/tenant/produk-cosmic.jpg",
    },
]);
const selectedTenant = ref(null);
const showTenantModal = ref(false);

const openTenantDetail = (tenant) => {
    selectedTenant.value = tenant;
    showTenantModal.value = true;
};

const closeTenantModal = () => {
    showTenantModal.value = false;
    selectedTenant.value = null;
};

// --- LOGIKA SCROLL ---
const scrollToProfile = () => {
    const element = document.getElementById("company-profile");
    element?.scrollIntoView({ behavior: "smooth" });
};

const scrollToStages = () => {
    document.getElementById("tahapan-inkubator")?.scrollIntoView({ behavior: "smooth" });
};

// --- BACK TO TOP ---
const showBackToTop = ref(false);

const handleScroll = () => {
    showBackToTop.value = window.scrollY > 500;
};

const scrollToTop = () => {
    window.scrollTo({ top: 0, behavior: "smooth" });
};

// --- DARK MODE TOGGLE ---
const isDarkMode = ref(false);

const toggleDarkMode = () => {
    isDarkMode.value = !isDarkMode.value;
    const html = document.querySelector("html");
    if (isDarkMode.value) {
        html.classList.add("dark");
        localStorage.setItem("theme", "dark");
    } else {
        html.classList.remove("dark");
        localStorage.setItem("theme", "light");
    }
};

const initTheme = () => {
    const savedTheme = localStorage.getItem("theme");
    const html = document.querySelector("html");

    // Default ke light mode
    if (savedTheme === "dark") {
        isDarkMode.value = true;
        html.classList.add("dark");
    } else {
        isDarkMode.value = false;
        html.classList.remove("dark");
        localStorage.setItem("theme", "light");
    }
};

onMounted(() => {
    updateCountdown();
    timer = setInterval(updateCountdown, 1000);
    window.addEventListener("scroll", handleScroll);
    window.addEventListener("keydown", handleEscape);
    initTheme();
});

onUnmounted(() => {
    clearInterval(timer);
    window.removeEventListener("scroll", handleScroll);
    window.removeEventListener("keydown", handleEscape);
    document.body.style.overflow = '';
});

// --- LOGIKA COUNTDOWN ---
const buka = props.programOpen?.tanggal_buka
    ? new Date(props.programOpen.tanggal_buka).getTime()
    : null;

const tutup = props.programOpen?.tanggal_tutup
    ? new Date(props.programOpen.tanggal_tutup).getTime()
    : null;

const now = new Date().getTime();

const clockTime = ref(Date.now());
const isBuka = computed(() => !!props.programOpen && clockTime.value >= buka && clockTime.value <= tutup);

const targetDate = buka && now < buka ? buka : tutup;

const days = ref(0);
const hours = ref(0);
const minutes = ref(0);
const seconds = ref(0);
let timer = null;

const updateCountdown = () => {
    const now = new Date().getTime();
    clockTime.value = now;
    const distance = targetDate - now;

    if (!targetDate || distance < 0) {
        days.value = hours.value = minutes.value = seconds.value = 0;
        clearInterval(timer);
        return;
    }

    days.value = Math.floor(distance / (1000 * 60 * 60 * 24));
    hours.value = Math.floor(
        (distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60),
    );
    minutes.value = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
    seconds.value = Math.floor((distance % (1000 * 60)) / 1000);
};
</script>

<template>
    <Head title="Pendaftaran Pelatihan" />
    <div
        class="brand-public-hero flex min-h-[100svh] flex-col items-center justify-center overflow-x-hidden px-4 pb-24 pt-24 transition-colors duration-300 dark:bg-zinc-950 sm:px-6 sm:pb-28 sm:pt-28"
    >
        <div class="absolute inset-0 z-0">
            <div
                class="absolute top-0 -left-4 h-72 w-72 animate-blob rounded-full bg-industry-blue opacity-10 mix-blend-multiply blur-3xl dark:opacity-20 dark:mix-blend-screen"
            ></div>
            <div
                class="animation-delay-2000 absolute top-0 -right-4 h-72 w-72 animate-blob rounded-full bg-brand-400 opacity-15 mix-blend-multiply blur-3xl dark:opacity-20 dark:mix-blend-screen"
            ></div>
            <div
                class="animation-delay-4000 absolute -bottom-8 left-20 h-72 w-72 animate-blob rounded-full bg-industry-gold opacity-10 mix-blend-multiply blur-3xl dark:opacity-10 dark:mix-blend-screen"
            ></div>
        </div>

        <div class="relative z-10 w-full max-w-4xl">
            <div class="mb-8 text-center sm:mb-12">
                <div class="brand-logo-frame mx-auto mb-6 h-20 w-20 rounded-[1.4rem] p-2">
                    <img src="/images/LOGO INBIS.png" alt="Logo INBIS BDI Medan" class="h-full w-full object-contain">
                </div>
                <p class="brand-section-kicker mb-3">Program Inkubator Bisnis BDI Medan</p>
                <h1
                    class="mx-auto max-w-3xl text-3xl sm:text-4xl md:text-5xl font-extrabold text-slate-900 dark:text-white mb-4 tracking-tight leading-tight [text-wrap:balance]"
                >
                    Pendaftaran Pelatihan
                    <span class="text-brand-700 dark:text-brand-300"
                        >Inkubator Bisnis</span
                    >
                </h1>
                <p
                    v-if="isBuka"
                    class="mx-auto max-w-xl text-base leading-relaxed text-slate-600 dark:text-slate-400 sm:text-lg"
                >
                    Segera daftarkan diri Anda sebelum pendaftaran ditutup!
                </p>
                <p v-else class="mx-auto max-w-xl text-base leading-relaxed text-slate-600 dark:text-slate-400 sm:text-lg">
                    Belum ada pendaftaran yang dibuka.
                </p>
            </div>

            <div v-if="isBuka" class="grid grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4 md:gap-8 mb-8 sm:mb-12">
                <div
                    class="brand-card flex min-w-0 flex-col items-center rounded-2xl p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6"
                >
                    <span
                        class="text-3xl font-black text-brand-700 dark:text-brand-300 sm:text-5xl md:text-6xl"
                        >{{ days }}</span
                    >
                    <span
                        class="mt-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 sm:text-sm sm:tracking-widest"
                        >Hari</span
                    >
                </div>
                <div
                    class="brand-card flex min-w-0 flex-col items-center rounded-2xl p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6"
                >
                    <span
                        class="text-3xl font-black text-brand-700 dark:text-brand-300 sm:text-5xl md:text-6xl"
                        >{{ hours }}</span
                    >
                    <span
                        class="mt-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 sm:text-sm sm:tracking-widest"
                        >Jam</span
                    >
                </div>
                <div
                    class="brand-card flex min-w-0 flex-col items-center rounded-2xl p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6"
                >
                    <span
                        class="text-3xl font-black text-brand-700 dark:text-brand-300 sm:text-5xl md:text-6xl"
                        >{{ minutes }}</span
                    >
                    <span
                        class="mt-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 sm:text-sm sm:tracking-widest"
                        >Menit</span
                    >
                </div>
                <div
                    class="brand-card flex min-w-0 flex-col items-center rounded-2xl p-4 dark:border-zinc-800 dark:bg-zinc-900 sm:p-6"
                >
                    <span
                        class="text-3xl sm:text-5xl md:text-6xl font-black text-red-500 animate-pulse"
                        >{{ seconds }}</span
                    >
                    <span
                        class="mt-2 text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400 sm:text-sm sm:tracking-widest"
                        >Detik</span
                    >
                </div>
            </div>

            <div
                class="flex flex-col sm:flex-row items-center justify-center gap-4"
            >
                <template v-if="canLogin">
                    <Link v-if="$page.props.auth.user && $page.props.auth.user.role !== 'user'" :href="route('dashboard')" class="brand-button-primary min-h-14 w-full px-10 py-4 text-center sm:w-auto">Buka Dashboard</Link>
                    <Link v-else-if="isBuka" :href="registrationTarget" class="brand-button-primary min-h-14 w-full px-10 py-4 text-center sm:w-auto">{{ registrationLabel }}</Link>
                    <Link v-if="!$page.props.auth.user" :href="route('login')" class="brand-button-secondary min-h-14 w-full px-10 py-4 text-center sm:w-auto">Masuk</Link>
                </template>
            </div>
            <div v-if="canViewLearning" class="mt-4 flex justify-center">
                <button type="button" @click="scrollToStages" class="brand-button-secondary w-full gap-2 px-8 py-3 sm:w-auto">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253" /></svg>
                    Lihat Materi
                </button>
            </div>
        </div>

        <button
            @click="scrollToProfile"
            class="group absolute bottom-4 left-1/2 flex -translate-x-1/2 flex-col items-center gap-1 text-slate-500 transition-colors hover:text-brand-700 dark:text-slate-400 dark:hover:text-brand-300 sm:bottom-5 sm:gap-2"
        >
            <span class="text-xs uppercase tracking-widest font-bold"
                >Profil BDI Medan</span
            >
            <svg
                class="w-6 h-6 animate-bounce"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M19 13l-7 7-7-7m14-8l-7 7-7-7"
                ></path>
            </svg>
        </button>
    </div>

    <!-- Dark Mode Toggle -->
    <button
        @click="toggleDarkMode"
        class="brand-floating-control fixed left-4 top-4 z-50 flex h-11 w-11 items-center justify-center rounded-full transition-all duration-300 hover:scale-110 sm:left-6 sm:top-6 sm:h-12 sm:w-12"
        :aria-label="isDarkMode ? 'Gunakan mode terang' : 'Gunakan mode gelap'"
    >
        <svg
            v-if="!isDarkMode"
            class="w-6 h-6 text-amber-500"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"
            />
        </svg>
        <svg
            v-else
            class="h-6 w-6 text-brand-200"
            fill="none"
            stroke="currentColor"
            viewBox="0 0 24 24"
        >
            <path
                stroke-linecap="round"
                stroke-linejoin="round"
                stroke-width="2"
                d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"
            />
        </svg>
    </button>

    <nav v-if="$page.props.auth.user" class="absolute right-0 top-0 z-40 flex items-start gap-2 p-4 sm:p-6">
        <button
            v-if="myRegistrations.length"
            type="button"
            class="brand-floating-control flex h-14 items-center gap-2 rounded-2xl px-3 transition sm:px-4"
            :aria-expanded="isRegistrationPanelOpen"
            aria-controls="registration-panel"
            @click="openRegistrationPanel"
        >
            <svg class="h-5 w-5 text-brand-700 dark:text-brand-300" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h5.586a1 1 0 0 1 .707.293l3.414 3.414a1 1 0 0 1 .293.707V19a2 2 0 0 1-2 2Z" /></svg>
            <span class="hidden text-sm font-black text-slate-800 dark:text-white sm:inline">Pendaftaran Saya</span>
            <span class="inline-flex h-6 min-w-6 items-center justify-center rounded-full bg-brand-700 px-1.5 text-xs font-black text-white">{{ myRegistrations.length }}</span>
        </button>
        <div class="relative">
            <button
                @click="isDropdownOpen = !isDropdownOpen"
                class="brand-floating-control group flex items-center gap-3 rounded-2xl px-4 py-2 transition-all"
            >
                <div class="flex flex-col text-right hidden sm:block">
                    <span
                        class="text-xs font-bold text-slate-500 uppercase tracking-widest dark:text-slate-400"
                        >Halo,</span
                    >
                    <span
                        class="text-sm font-bold text-slate-900 dark:text-white"
                        >{{ $page.props.auth.user.name }}</span
                    >
                </div>
                <div
                    class="flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-industry-blue to-brand-600 font-bold uppercase text-white shadow-lg shadow-brand-200 dark:shadow-none"
                >
                    {{ $page.props.auth.user.name.substring(0, 1) }}
                </div>
            </button>

            <transition
                enter-active-class="transition ease-out duration-200"
                enter-from-class="transform opacity-0 scale-95"
                enter-to-class="transform opacity-100 scale-100"
                leave-active-class="transition ease-in duration-75"
                leave-from-class="transform opacity-100 scale-100"
                leave-to-class="transform opacity-0 scale-95"
            >
                <div
                    v-if="isDropdownOpen"
                    class="absolute right-0 mt-3 w-48 bg-white dark:bg-zinc-900 rounded-2xl shadow-xl border border-slate-100 dark:border-zinc-800 py-2 z-50"
                >
                    <Link
                        :href="route('profile.edit')"
                        class="flex items-center gap-3 px-4 py-3 text-sm text-slate-700 dark:text-slate-300 hover:bg-slate-50 dark:hover:bg-zinc-800 transition-colors"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                            />
                        </svg>
                        Edit Profil
                    </Link>

                    <div
                        class="h-px bg-slate-100 dark:bg-zinc-800 my-1 mx-2"
                    ></div>

                    <button
                        @click="logout"
                        class="w-full flex items-center gap-3 px-4 py-3 text-sm text-red-600 hover:bg-red-50 dark:hover:bg-red-900/20 transition-colors"
                    >
                        <svg
                            xmlns="http://www.w3.org/2000/svg"
                            class="h-4 w-4"
                            fill="none"
                            viewBox="0 0 24 24"
                            stroke="currentColor"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"
                            />
                        </svg>
                        Keluar
                    </button>
                </div>
            </transition>
        </div>
    </nav>

    <transition enter-active-class="transition duration-200 ease-out" enter-from-class="opacity-0" enter-to-class="opacity-100" leave-active-class="transition duration-150 ease-in" leave-from-class="opacity-100" leave-to-class="opacity-0">
        <div v-if="isRegistrationPanelOpen" class="fixed inset-0 z-[70] flex justify-end bg-slate-950/50 backdrop-blur-sm" @click.self="closeRegistrationPanel">
            <section id="registration-panel" role="dialog" aria-modal="true" aria-labelledby="registration-panel-title" class="flex h-full w-full flex-col bg-slate-50 shadow-2xl dark:bg-zinc-950 sm:max-w-lg">
                <header class="flex items-start justify-between gap-4 border-b border-slate-200 bg-white px-5 py-5 dark:border-zinc-800 dark:bg-zinc-900 sm:px-6">
                    <div><p class="text-xs font-black uppercase tracking-[0.16em] text-brand-700 dark:text-brand-300">Seleksi calon tenant</p><h2 id="registration-panel-title" class="mt-1 text-xl font-black text-slate-950 dark:text-white">Pendaftaran Saya</h2><p class="mt-1 text-sm text-slate-500 dark:text-zinc-400">{{ myRegistrations.length }} program telah Anda ikuti.</p></div>
                    <button type="button" class="rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm font-black text-slate-600 transition hover:bg-slate-50 dark:border-zinc-700 dark:bg-zinc-800 dark:text-zinc-200" @click="closeRegistrationPanel">Tutup</button>
                </header>

                <div class="flex-1 space-y-3 overflow-y-auto p-4 sm:p-6">
                    <article v-for="registration in myRegistrations" :key="registration.id" class="rounded-2xl border border-slate-200 bg-white p-4 shadow-sm dark:border-zinc-700 dark:bg-zinc-900">
                        <div class="flex items-start justify-between gap-3"><p class="text-xs font-black uppercase tracking-[0.12em] text-slate-400">Program inkubasi</p><span class="shrink-0 rounded-full px-2.5 py-1 text-xs font-black ring-1" :class="registrationStatusClass(registration.status)">{{ registrationStatusLabel(registration.status) }}</span></div>
                        <h3 class="mt-3 text-base font-black leading-6 text-slate-900 dark:text-white">{{ registration.inkubis?.nama_program }}</h3>
                        <div class="mt-3 rounded-xl bg-slate-50 p-3 text-sm dark:bg-zinc-800/80">
                            <template v-if="!['accepted', 'rejected'].includes(registration.status)"><p class="text-xs font-bold uppercase tracking-wide text-slate-400">Tahap saat ini</p><p class="mt-1 font-bold text-slate-700 dark:text-zinc-200">{{ registrationStageLabel(registration.current_stage) }}</p></template>
                            <template v-else-if="registration.status === 'rejected'"><p class="text-xs font-bold uppercase tracking-wide text-red-500">Alasan</p><p class="mt-1 text-slate-700 dark:text-zinc-200">{{ registration.rejection_reason || 'Belum ada keterangan.' }}</p></template>
                            <template v-else><p class="text-xs font-bold uppercase tracking-wide text-emerald-600">Hasil seleksi</p><p class="mt-1 font-bold text-slate-700 dark:text-zinc-200">Anda telah ditetapkan sebagai tenant.</p></template>
                        </div>
                        <Link v-if="$page.props.auth.user.role === 'user'" :href="route('applications.show', registration.id)" class="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-black text-white transition hover:bg-brand-800">Lihat progres seleksi</Link>
                        <Link v-if="registration.status === 'accepted' && $page.props.auth.user.role === 'tenant'" :href="route('applications.show', registration.id)" class="mt-4 inline-flex w-full items-center justify-center rounded-xl bg-brand-700 px-4 py-2.5 text-sm font-black text-white transition hover:bg-brand-800">Lihat hasil seleksi</Link>
                    </article>
                </div>
            </section>
        </div>
    </transition>

    <!-- Inkubator Bisnis Section -->
    <div
        id="company-profile"
        class="brand-section px-4 py-12 dark:bg-zinc-900 sm:px-6 sm:py-16"
    >
        <div class="max-w-6xl mx-auto">
            <!-- Header -->
            <div class="mb-10 text-center sm:mb-16">
                <span
                    class="text-sm font-semibold uppercase tracking-wider text-brand-700"
                    >Program Unggulan</span
                >
                <h2
                    class="mt-2 mb-4 text-2xl sm:text-3xl md:text-4xl font-bold leading-tight text-slate-900 dark:text-white [text-wrap:balance]"
                >
                    Inkubator
                    <span class="text-brand-700">Bisnis BDI Medan</span>
                </h2>
                <p class="mx-auto max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400 sm:text-base">
                    Program pengembangan wirausaha yang komprehensif untuk
                    membantu calon wirausaha mengubah ide menjadi bisnis yang
                    berkelanjutan dan menguntungkan.
                </p>
            </div>

            <!-- Main Content -->
            <div class="flex flex-col lg:flex-row items-center gap-8">
                <div class="w-full lg:w-1/2">
                    <div class="relative">
                        <div
                            class="absolute -inset-4 rounded-3xl bg-gradient-to-r from-industry-blue to-brand-500 opacity-20 blur-lg"
                        ></div>
                        <div class="brand-visual-panel relative flex h-64 items-center justify-center rounded-3xl shadow-2xl sm:h-[25rem]">
                            <div class="relative flex flex-col items-center gap-5 px-6 text-center text-white">
                                <div class="brand-logo-frame h-28 w-28 rounded-[2rem] p-3 sm:h-32 sm:w-32">
                                    <img src="/images/LOGO INBIS.png" alt="Logo INBIS BDI Medan" class="h-full w-full object-contain">
                                </div>
                                <div>
                                    <p class="brand-kicker text-[10px]">Tumbuh · Terhubung · Berkelanjutan</p>
                                    <span class="mt-2 block text-lg font-black sm:text-xl">Inkubator Bisnis BDI Medan</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="w-full lg:w-1/2 space-y-6">
                    <p
                        class="text-base leading-7 text-slate-600 dark:text-slate-400 sm:text-lg sm:leading-8 sm:text-justify"
                    >
                        <strong class="text-slate-900 dark:text-white"
                            >Inkubator Bisnis BDI Medan</strong
                        >
                        adalah program unggulan yang dirancang khusus untuk
                        mempercepat pertumbuhan usaha rintisan dan UMKM sektor
                        industri. Program dilaksanakan melalui pembelajaran
                        berbasis praktik dan pendampingan intensif.
                    </p>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="brand-card brand-card-interactive rounded-2xl p-4 dark:border-zinc-700 dark:bg-zinc-800">
                            <div class="brand-icon-tile mb-3 h-10 w-10 rounded-xl dark:bg-brand-900/30">
                                <svg
                                    class="h-6 w-6 text-brand-700"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M13 10V3L4 14h7v7l9-11h-7z"
                                    />
                                </svg>
                            </div>
                            <h4
                                class="font-bold text-slate-900 dark:text-white mb-2"
                            >
                                Target Program
                            </h4>
                            <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400 sm:text-justify">
                                Memberikan pendampingan intensif dan eksklusif
                                selama 1 tahun untuk tenant terpilih, mulai dari
                                standarisasi produk, legalitas, hingga uji
                                pemasaran.
                            </p>
                        </div>
                        <div class="brand-card brand-card-interactive rounded-2xl p-4 dark:border-zinc-700 dark:bg-zinc-800">
                            <div class="brand-icon-tile mb-3 h-10 w-10 rounded-xl dark:bg-brand-900/30">
                                <svg
                                    class="h-6 w-6 text-brand-700"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"
                                    />
                                </svg>
                            </div>
                            <h4
                                class="font-bold text-slate-900 dark:text-white mb-2"
                            >
                                Keberlanjutan Alumni
                            </h4>
                            <p class="text-sm leading-relaxed text-slate-500 dark:text-slate-400 sm:text-justify">
                                Lulusan inkubator terus didukung pasca-program
                                melalui monitoring berkala dan fasilitasi
                                pameran untuk memastikan bisnis tetap tumbuh.
                            </p>
                        </div>
                    </div>

                    <div class="flex flex-wrap gap-4">
                        <div
                            class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400"
                        >
                            <svg
                                class="h-5 w-5 text-brand-600"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />
                            </svg>
                            <span>Mentoring Bisnis 1-on-1</span>
                        </div>
                        <div
                            class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400"
                        >
                            <svg
                                class="h-5 w-5 text-brand-600"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />
                            </svg>
                            <span>Akses Pasar & Pendanaan</span>
                        </div>
                        <div
                            class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400"
                        >
                            <svg
                                class="h-5 w-5 text-brand-600"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M5 13l4 4L19 7"
                                />
                            </svg>
                            <span>Legalitas</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Tahapan Inkubasi Section -->
    <div v-if="canViewLearning" id="tahapan-inkubator" class="brand-section-muted scroll-mt-4 px-4 py-12 dark:bg-zinc-950 sm:px-6 sm:py-16">
        <div class="max-w-6xl mx-auto">
            <div class="mb-10 text-center sm:mb-12">
                <span
                    class="text-sm font-semibold uppercase tracking-wider text-brand-700"
                    >Proses</span
                >
                <h2
                    class="mt-2 mb-4 text-2xl sm:text-3xl md:text-4xl font-bold leading-tight text-slate-900 dark:text-white [text-wrap:balance]"
                >
                    Tahapan
                    <span class="text-brand-700">Inkubator Bisnis</span>
                </h2>
                <p class="mx-auto max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400 sm:text-base">
                    Program inkubasi bisnis kami terdiri dari 3 tahapan utama
                    untuk memastikan kesuksesan tenant
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <Link
                    v-for="(stage, index) in stages"
                    :key="stage.id"
                    :href="route('learning.show', stage.slug)"
                    class="relative group focus:outline-none"
                >
                    <!-- Connector Line -->
                    <div
                        v-if="index < stages.length - 1"
                        class="absolute left-full top-10 z-0 hidden h-0.5 w-full bg-gradient-to-r from-industry-blue to-brand-500 md:block"
                    ></div>

                    <div
                        class="brand-card brand-card-interactive relative z-10 h-full rounded-2xl p-6 dark:border-zinc-800 dark:bg-zinc-900 group-focus-visible:ring-4 group-focus-visible:ring-brand-200"
                    >
                        <div
                            class="absolute -top-5 left-6 flex h-10 w-10 items-center justify-center rounded-xl bg-gradient-to-br from-industry-blue to-brand-600 text-lg font-bold text-white shadow-lg"
                        >
                            {{ index + 1 }}
                        </div>
                        <div class="mt-4">
                            <div
                                class="brand-icon-tile mb-4 h-12 w-12 rounded-xl dark:bg-brand-900/20"
                            >
                                <svg
                                    class="h-6 w-6 text-brand-700"
                                    fill="none"
                                    stroke="currentColor"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        :d="stage.icon"
                                    />
                                </svg>
                            </div>
                            <h3
                                class="text-lg font-bold text-slate-900 dark:text-white mb-2"
                            >
                                {{ stage.title }}
                            </h3>
                            <p
                                class="text-sm leading-relaxed text-slate-600 dark:text-slate-400 md:line-clamp-3"
                            >
                                {{ stage.description }}
                            </p>
                            <span class="mt-4 inline-flex items-center gap-1 text-xs font-bold text-brand-700">Buka materi <span aria-hidden="true">→</span></span>
                        </div>
                    </div>
                </Link>
            </div>
        </div>
    </div>

    <!-- Benefits Section -->
    <div class="brand-section px-4 py-12 dark:bg-zinc-900 sm:px-6 sm:py-16">
        <div class="max-w-6xl mx-auto">
            <div class="mb-10 text-center sm:mb-12">
                <span
                    class="text-sm font-semibold uppercase tracking-wider text-brand-700"
                    >Keuntungan</span
                >
                <h2
                    class="mt-2 mb-4 text-2xl sm:text-3xl md:text-4xl font-bold leading-tight text-slate-900 dark:text-white [text-wrap:balance]"
                >
                    Manfaat <span class="text-brand-700">Calon Tenant</span>
                </h2>
                <p class="mx-auto max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400 sm:text-base">
                    Bergabung dengan program inkubasi BDI Medan dan dapatkan
                    berbagai manfaat eksklusif
                </p>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
                <div
                    v-for="benefit in benefits"
                    :key="benefit.title"
                    class="brand-card brand-card-interactive group rounded-2xl p-5 dark:border-zinc-700 dark:bg-zinc-800"
                >
                    <div
                        class="mb-4 flex h-11 w-11 items-center justify-center rounded-xl bg-gradient-to-br from-industry-blue to-brand-600 transition-transform group-hover:scale-110"
                    >
                        <svg
                            class="w-5 h-5 text-white"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                :d="benefit.icon"
                            />
                        </svg>
                    </div>
                    <h3
                        class="text-base font-bold text-slate-900 dark:text-white mb-2"
                    >
                        {{ benefit.title }}
                    </h3>
                    <p
                        class="text-sm leading-relaxed text-slate-600 dark:text-slate-400 sm:line-clamp-2"
                    >
                        {{ benefit.description }}
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Tenant Section -->
    <div class="brand-section-muted px-4 py-12 dark:bg-zinc-950 sm:px-6 sm:py-16">
        <div class="max-w-6xl mx-auto">
            <div class="mb-10 text-center sm:mb-12">
                <span
                    class="text-sm font-semibold uppercase tracking-wider text-brand-700"
                    >Tenant Kami</span
                >
                <h2
                    class="mt-2 mb-4 text-2xl sm:text-3xl md:text-4xl font-bold leading-tight text-slate-900 dark:text-white [text-wrap:balance]"
                >
                    Tenant <span class="text-brand-700">Inkubator Bisnis</span>
                </h2>
                <p class="mx-auto max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-400 sm:text-base">
                    Berbagai tenant yang telah bergabung dan berkembang bersama
                    BDI Medan
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
                <div
                    v-for="tenant in tenants"
                    :key="tenant.id"
                    class="brand-card brand-card-interactive group overflow-hidden rounded-2xl dark:border-zinc-800 dark:bg-zinc-900"
                >
                    <div
                        class="flex h-36 items-center justify-center bg-gradient-to-br from-brand-100 via-sky-50 to-amber-50 dark:from-brand-900/30 dark:to-brand-950/30"
                    >
                        <div
                            class="w-16 h-16 bg-white dark:bg-zinc-800 rounded-xl shadow-md flex items-center justify-center"
                        >
                            <span class="text-2xl font-bold text-brand-700">{{
                                tenant.name.charAt(0)
                            }}</span>
                        </div>
                    </div>
                    <div class="p-4">
                        <span
                            class="block break-words text-xs font-semibold uppercase leading-relaxed tracking-wider text-brand-700"
                            >{{ tenant.product }}</span
                        >
                        <h3
                            class="mt-1 mb-2 break-words text-base font-bold leading-snug text-slate-900 dark:text-white"
                        >
                            {{ tenant.name }}
                        </h3>
                        <p
                            class="text-slate-600 dark:text-slate-400 text-sm mb-3 line-clamp-2"
                        >
                            {{ tenant.description }}
                        </p>
                        <button
                            @click="openTenantDetail(tenant)"
                            class="brand-button-secondary w-full gap-2 px-3 py-2.5 text-sm dark:border-zinc-700 dark:bg-zinc-800 dark:text-slate-200"
                        >
                            <span>Lihat Detail</span>
                            <svg
                                class="w-4 h-4"
                                fill="none"
                                stroke="currentColor"
                                viewBox="0 0 24 24"
                            >
                                <path
                                    stroke-linecap="round"
                                    stroke-linejoin="round"
                                    stroke-width="2"
                                    d="M9 5l7 7-7 7"
                                />
                            </svg>
                        </button>
                    </div>
                </div>
            </div>

            <!-- CTA -->
            <div class="brand-hero mt-12 rounded-[2rem] p-7 text-center sm:p-10">
                <p class="brand-kicker text-xs">Mulai perjalanan usaha</p>
                <h3 class="mt-2 text-2xl font-black text-white">Bertumbuh bersama INBIS BDI Medan</h3>
                <p class="mx-auto mb-6 mt-3 max-w-lg text-sm leading-relaxed text-brand-100 sm:text-base">
                    Tertarik untuk bergabung dengan program inkubasi kami?
                </p>
                
                
                <template v-if="isBuka">
                    <Link
                        v-if="canLogin"
                        :href="registrationTarget"
                        class="brand-button-primary gap-2 rounded-2xl px-8 py-4"
                    >
                        <span>{{ registrationLabel }}</span>
                        
                    </Link>
                </template>

                <template v-else>
                    <button
                        v-if="canLogin"
                        disabled
                        class="inline-flex cursor-not-allowed items-center gap-2 rounded-2xl bg-white/15 px-8 py-4 font-bold text-white/65 ring-1 ring-white/20"
                    >
                        <span>Pendaftaran Ditutup</span>
                        <svg
                            class="w-5 h-5"
                            fill="none"
                            stroke="currentColor"
                            viewBox="0 0 24 24"
                        >
                            <path
                                stroke-linecap="round"
                                stroke-linejoin="round"
                                stroke-width="2"
                                d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"
                            />
                        </svg>
                    </button>
                </template>
            </div>
        </div>
    </div>

    <!-- Tenant Detail Modal -->
    <transition
        enter-active-class="transition ease-out duration-300"
        enter-from-class="opacity-0"
        enter-to-class="opacity-100"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100"
        leave-to-class="opacity-0"
    >
        <div
            v-if="showTenantModal"
            class="fixed inset-0 z-50 flex items-start justify-center overflow-y-auto p-4 bg-black/70 backdrop-blur-sm sm:items-center"
            @click="closeTenantModal"
        >
            <transition
                enter-active-class="transition ease-out duration-300"
                enter-from-class="opacity-0 scale-95"
                enter-to-class="opacity-100 scale-100"
                leave-active-class="transition ease-in duration-200"
                leave-from-class="opacity-100 scale-100"
                leave-to-class="opacity-0 scale-95"
            >
                <div
                    v-if="selectedTenant"
                    class="my-auto max-h-[calc(100dvh-2rem)] w-full max-w-md overflow-y-auto rounded-2xl bg-white shadow-2xl dark:bg-zinc-900"
                    @click.stop
                >
                    <!-- Header -->
                    <div
                        class="brand-hero relative flex h-32 items-center justify-center"
                    >
                        <div
                            class="relative w-20 h-20 bg-white rounded-xl shadow-lg flex items-center justify-center overflow-hidden"
                        >
                            <img
                                v-if="selectedTenant.image"
                                :src="selectedTenant.image"
                                class="w-full h-full object-cover"
                                alt="Logo"
                            />
                            <span
                                v-else
                                class="text-3xl font-bold text-brand-700"
                                >{{ selectedTenant.name.charAt(0) }}</span
                            >
                        </div>
                    </div>

                    <div class="p-6">
                        <!-- Kategori Badge -->
                        <span
                            class="mb-3 inline-block rounded-full bg-brand-100 px-3 py-1 text-xs font-semibold text-brand-800 dark:bg-brand-900/30 dark:text-brand-200"
                            >{{ selectedTenant.kategori }}</span
                        >

                        <!-- Nama Tenant -->
                        <h3
                            class="text-xl font-bold text-slate-900 dark:text-white mb-1"
                        >
                            {{ selectedTenant.name }}
                        </h3>

                        <!-- Produk -->
                        <p
                            class="mb-4 font-medium text-brand-700 dark:text-brand-300"
                        >
                            {{ selectedTenant.product }}
                        </p>

                        <!-- Info Grid -->
                        <div class="space-y-3 mb-4">
                            <div class="flex items-center gap-3 text-sm">
                                <div
                                    class="brand-icon-tile flex h-8 w-8 flex-shrink-0 rounded-lg dark:bg-zinc-800"
                                >
                                    <svg
                                        class="h-4 w-4 text-brand-700"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"
                                        />
                                    </svg>
                                </div>
                                <span
                                    class="text-slate-600 dark:text-slate-400"
                                    >{{ selectedTenant.owner }}</span
                                >
                            </div>
                            <div class="flex items-start gap-3 text-sm">
                                <div
                                    class="brand-icon-tile mt-0.5 flex h-8 w-8 flex-shrink-0 rounded-lg dark:bg-zinc-800"
                                >
                                    <svg
                                        class="h-4 w-4 text-brand-700"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"
                                        />
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"
                                        />
                                    </svg>
                                </div>
                                <span
                                    class="text-slate-600 dark:text-slate-400 leading-relaxed"
                                    >{{ selectedTenant.address }}</span
                                >
                            </div>
                            <div class="flex items-center gap-3 text-sm">
                                <div
                                    class="brand-icon-tile flex h-8 w-8 flex-shrink-0 rounded-lg dark:bg-zinc-800"
                                >
                                    <svg
                                        class="h-4 w-4 text-brand-700"
                                        fill="none"
                                        stroke="currentColor"
                                        viewBox="0 0 24 24"
                                    >
                                        <path
                                            stroke-linecap="round"
                                            stroke-linejoin="round"
                                            stroke-width="2"
                                            d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"
                                        />
                                    </svg>
                                </div>
                                <span
                                    class="text-slate-600 dark:text-slate-400"
                                    >{{ selectedTenant.phone }}</span
                                >
                            </div>
                        </div>

                        <!-- Gambar Produk -->
                        <div
                            v-if="selectedTenant.produkImage"
                            class="aspect-video bg-slate-100 dark:bg-zinc-800 rounded-xl overflow-hidden mb-4"
                        >
                            <img
                                :src="selectedTenant.produkImage"
                                class="w-full h-full object-cover"
                                alt="Produk"
                            />
                        </div>

                        <!-- Tombol -->
                        <div class="flex gap-3">
                            <button
                                @click="closeTenantModal"
                                class="flex-1 py-2.5 px-4 bg-slate-100 dark:bg-zinc-800 hover:bg-slate-200 dark:hover:bg-zinc-700 text-slate-700 dark:text-slate-300 font-semibold rounded-lg transition-colors text-sm"
                            >
                                Tutup
                            </button>
                            <Link
                                v-if="canLogin && isBuka"
                                :href="registrationTarget"
                                class="brand-button-primary flex-1 px-4 py-2.5 text-center text-sm"
                            >
                                {{ registrationLabel }}
                            </Link>
                        </div>
                    </div>
                </div>
            </transition>
        </div>
    </transition>

    <!-- Back to Top Button -->
    <transition
        enter-active-class="transition ease-out duration-300"
        enter-from-class="opacity-0 translate-y-4"
        enter-to-class="opacity-100 translate-y-0"
        leave-active-class="transition ease-in duration-200"
        leave-from-class="opacity-100 translate-y-0"
        leave-to-class="opacity-0 translate-y-4"
    >
        <button
            v-if="showBackToTop"
            @click="scrollToTop"
            class="brand-button-primary group fixed bottom-4 right-4 z-50 h-11 w-11 rounded-full p-0 sm:bottom-8 sm:right-8 sm:h-12 sm:w-12"
            aria-label="Back to top"
        >
            <svg
                class="w-6 h-6 group-hover:-translate-y-0.5 transition-transform"
                fill="none"
                stroke="currentColor"
                viewBox="0 0 24 24"
            >
                <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M5 10l7-7m0 0l7 7m-7-7v18"
                />
            </svg>
        </button>
    </transition>

    <!-- Footer -->
    <footer
        class="border-t border-brand-100 bg-white px-4 py-8 dark:border-zinc-800 dark:bg-zinc-900 sm:px-6"
    >
        <div class="max-w-6xl mx-auto">
            <div
                class="flex flex-col md:flex-row items-center justify-between gap-6"
            >
                <div class="flex items-center gap-4">
                    <div class="brand-logo-frame h-12 w-12 rounded-xl p-1.5">
                        <img src="/images/LOGO INBIS.png" alt="Logo INBIS BDI Medan" class="h-full w-full object-contain">
                    </div>
                    <div>
                        <h4 class="font-bold text-slate-900 dark:text-white">
                            BDI Medan
                        </h4>
                        <p class="text-sm text-slate-500 dark:text-slate-400">
                            Balai Diklat Industri Medan
                        </p>
                    </div>
                </div>
                <div class="text-center md:text-right">
                    <p class="mt-1 text-xs text-slate-400 dark:text-slate-500">
                        © 2026 Kementerian Perindustrian Republik Indonesia
                    </p>
                </div>
            </div>
        </div>
    </footer>
</template>

<style>
/* CSS Kamu yang lama tetap dipertahankan */
@keyframes blob {
    0% {
        transform: translate(0px, 0px) scale(1);
    }
    33% {
        transform: translate(30px, -50px) scale(1.1);
    }
    66% {
        transform: translate(-20px, 20px) scale(0.9);
    }
    100% {
        transform: translate(0px, 0px) scale(1);
    }
}
.animate-blob {
    animation: blob 7s infinite;
}
.animation-delay-2000 {
    animation-delay: 2s;
}
.animation-delay-4000 {
    animation-delay: 4s;
}

/* Tambahan kelancaran scroll jika browser tidak mendukung smooth behavior lewat JS */
html {
    scroll-behavior: smooth;
}
</style>
