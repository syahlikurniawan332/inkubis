<script setup>
import { onMounted, ref } from "vue";
import ApplicationLogo from "@/Components/ApplicationLogo.vue";
import Dropdown from "@/Components/Dropdown.vue";
import DropdownLink from "@/Components/DropdownLink.vue";
import NavLink from "@/Components/NavLink.vue";
import ResponsiveNavLink from "@/Components/ResponsiveNavLink.vue";
import AdminSidebar from "@/Components/AdminSidebar.vue";
import { Link } from "@inertiajs/vue3";
import { usePage } from '@inertiajs/vue3'

const page = usePage()

const showingNavigationDropdown = ref(false);
const adminSidebarCollapsed = ref(false);

function updateAdminSidebar(collapsed) {
    adminSidebarCollapsed.value = collapsed;
    window.localStorage.setItem('inkubis-admin-sidebar-collapsed', collapsed ? '1' : '0');
}

onMounted(() => {
    adminSidebarCollapsed.value = window.localStorage.getItem('inkubis-admin-sidebar-collapsed') === '1';
});
</script>

<template>
    <div>
        <AdminSidebar
            v-if="page.props.auth.user?.role === 'super_admin'"
            :collapsed="adminSidebarCollapsed"
            @update:collapsed="updateAdminSidebar"
        />
        <div
            class="brand-app-shell min-h-screen transition-[padding] duration-300"
            :class="page.props.auth.user?.role === 'super_admin' ? (adminSidebarCollapsed ? 'lg:pl-20' : 'lg:pl-72') : ''"
        >
            <nav
                class="border-b border-brand-100 bg-white/95 backdrop-blur"
                :class="page.props.auth.user?.role === 'super_admin' ? 'lg:hidden' : ''"
            >
                <!-- Primary Navigation Menu -->
                <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                    <div class="flex h-16 justify-between">
                        <div class="flex">
                            <!-- Logo -->
                            <div class="flex shrink-0 items-center">
                                <Link :href="route('welcome')">
                                    <img
                                        src="/images/LOGO INBIS.png"
                                        alt="Logo Inkubator Bisnis"
                                        class="block h-16 w-16 object-contain"
                                    />
                                </Link>
                            </div>

                            <!-- Navigation Links -->
                            <div
                                v-if="page.props.auth.user?.role !== 'super_admin'"
                                class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex"
                            >
                                <NavLink
                                    :href="route('dashboard')"
                                    :active="route().current('dashboard') || route().current('*.dashboard')"
                                >
                                    Dashboard
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'super_admin'"
                                    :href="route('admin.kelola-user')"
                                    :active="route().current('admin.kelola-user')"
                                >
                                    Manajemen User
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'super_admin'"
                                    :href="route('admin.kelola-program')"
                                    :active="route().current('admin.kelola-program')"
                                >
                                    Manajemen Program
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'super_admin'"
                                    :href="route('admin.learning.index')"
                                    :active="route().current('admin.learning.*')"
                                >
                                    Kelola Materi
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'super_admin'"
                                    :href="route('admin.monitoring.index')"
                                    :active="route().current('admin.monitoring.*')"
                                >
                                    Monitoring Tenant
                                </NavLink>
                                <NavLink
                                    v-if="['user', 'tenant'].includes(page.props.auth.user?.role)"
                                    :href="route('learning.show', 'pra-inkubasi')"
                                    :active="route().current('learning.show')"
                                >
                                    Materi Inkubasi
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'tenant'"
                                    :href="route('tenant.profile')"
                                    :active="route().current('tenant.profile*')"
                                >
                                    Profil Usaha
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'tenant'"
                                    :href="route('tenant.progress.index')"
                                    :active="route().current('tenant.progress.*')"
                                >
                                    Perkembangan
                                </NavLink>
                                <NavLink
                                    v-if="page.props.auth.user?.role === 'tenant'"
                                    :href="route('tenant.evaluations.index')"
                                    :active="route().current('tenant.evaluations.*')"
                                >
                                    Evaluasi Usaha
                                </NavLink>
                            </div>
                        </div>

                        <div class="hidden sm:ms-6 sm:flex sm:items-center">
                            <!-- Settings Dropdown -->
                            <div class="relative ms-3">
                                <Dropdown align="right" width="48">
                                    <template #trigger>
                                        <span class="inline-flex rounded-md">
                                            <button
                                                type="button"
                                                class="inline-flex items-center rounded-md border border-transparent bg-white px-3 py-2 text-sm font-medium leading-4 text-gray-500 transition duration-150 ease-in-out hover:text-gray-700 focus:outline-none"
                                            >
                                                {{ $page.props.auth.user.name }}

                                                <svg
                                                    class="-me-0.5 ms-2 h-4 w-4"
                                                    xmlns="http://www.w3.org/2000/svg"
                                                    viewBox="0 0 20 20"
                                                    fill="currentColor"
                                                >
                                                    <path
                                                        fill-rule="evenodd"
                                                        d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                                        clip-rule="evenodd"
                                                    />
                                                </svg>
                                            </button>
                                        </span>
                                    </template>

                                    <template #content>
                                        <DropdownLink
                                            :href="route('profile.edit')"
                                        >
                                            Profil Akun
                                        </DropdownLink>
                                        <DropdownLink
                                            :href="route('logout')"
                                            method="post"
                                            as="button"
                                        >
                                            Log Out
                                        </DropdownLink>
                                    </template>
                                </Dropdown>
                            </div>
                        </div>

                        <!-- Hamburger -->
                        <div class="-me-2 flex items-center sm:hidden">
                            <button
                                aria-label="Buka menu navigasi"
                                :aria-expanded="showingNavigationDropdown"
                                @click="showingNavigationDropdown = !showingNavigationDropdown"
                                class="inline-flex items-center justify-center rounded-md p-2 text-gray-400 transition duration-150 ease-in-out hover:bg-gray-100 hover:text-gray-500 focus:bg-gray-100 focus:text-gray-500 focus:outline-none"
                            >
                                <svg
                                    class="h-6 w-6"
                                    stroke="currentColor"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                >
                                    <path
                                        :class="{
                                            hidden: showingNavigationDropdown,
                                            'inline-flex':
                                                !showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M4 6h16M4 12h16M4 18h16"
                                    />
                                    <path
                                        :class="{
                                            hidden: !showingNavigationDropdown,
                                            'inline-flex':
                                                showingNavigationDropdown,
                                        }"
                                        stroke-linecap="round"
                                        stroke-linejoin="round"
                                        stroke-width="2"
                                        d="M6 18L18 6M6 6l12 12"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Responsive Navigation Menu -->
                <div
                    :class="{
                        block: showingNavigationDropdown,
                        hidden: !showingNavigationDropdown,
                    }"
                    class="sm:hidden"
                >
                    <div class="space-y-1 pb-3 pt-2">
                        <ResponsiveNavLink
                            :href="route('dashboard')"
                            :active="route().current('dashboard')"
                        >
                            Dashboard
                        </ResponsiveNavLink>
                    </div>

                    <div v-if="page.props.auth.user?.role === 'super_admin'" class="space-y-1 pb-3">
                        <ResponsiveNavLink :href="route('admin.kelola-user')" :active="route().current('admin.kelola-user')">Manajemen User</ResponsiveNavLink>
                    </div>
                    <div v-if="page.props.auth.user?.role === 'super_admin'" class="space-y-1 pb-3">
                        <ResponsiveNavLink :href="route('admin.kelola-program')" :active="route().current('admin.kelola-program')">Manajemen Program</ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('admin.learning.index')" :active="route().current('admin.learning.*')">Kelola Materi</ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('admin.monitoring.index')" :active="route().current('admin.monitoring.*')">Monitoring Tenant</ResponsiveNavLink>
                        <ResponsiveNavLink :href="route('admin.evaluations.index')" :active="route().current('admin.evaluations.*')">Evaluasi Formal</ResponsiveNavLink>
                    </div>

                    <div v-if="['user', 'tenant'].includes(page.props.auth.user?.role)" class="space-y-1 pb-3">
                        <ResponsiveNavLink :href="route('learning.show', 'pra-inkubasi')" :active="route().current('learning.show')">Materi Inkubasi</ResponsiveNavLink>
                        <ResponsiveNavLink v-if="page.props.auth.user?.role === 'tenant'" :href="route('tenant.profile')" :active="route().current('tenant.profile*')">Profil Usaha</ResponsiveNavLink>
                        <ResponsiveNavLink v-if="page.props.auth.user?.role === 'tenant'" :href="route('tenant.progress.index')" :active="route().current('tenant.progress.*')">Perkembangan</ResponsiveNavLink>
                        <ResponsiveNavLink v-if="page.props.auth.user?.role === 'tenant'" :href="route('tenant.evaluations.index')" :active="route().current('tenant.evaluations.*')">Evaluasi Usaha</ResponsiveNavLink>
                    </div>

                    <!-- Responsive Settings Options -->
                    <div class="border-t border-gray-200 pb-1 pt-4">
                        <div class="px-4">
                            <div class="text-base font-medium text-gray-800">
                                {{ $page.props.auth.user.name }}
                            </div>
                            <div class="text-sm font-medium text-gray-500">
                                {{ $page.props.auth.user.email }}
                            </div>
                        </div>

                        <div class="mt-3 space-y-1">
                            <ResponsiveNavLink :href="route('profile.edit')">
                                Profil Akun
                            </ResponsiveNavLink>
                            <ResponsiveNavLink
                                :href="route('logout')"
                                method="post"
                                as="button"
                            >
                                Log Out
                            </ResponsiveNavLink>
                        </div>
                    </div>
                </div>
            </nav>

            <!-- Page Heading -->
            <header class="bg-white shadow" v-if="$slots.header">
                <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8">
                    <slot name="header" />
                </div>
            </header>

            <!-- Page Content -->
            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
