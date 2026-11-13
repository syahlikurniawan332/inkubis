<script setup>
import ConfirmDialog from '@/Components/ConfirmDialog.vue';
import InputError from '@/Components/InputError.vue';
import Modal from '@/Components/Modal.vue';
import AuthenticatedLayout from "@/Layouts/AuthenticatedLayout.vue";
import { Head, useForm, usePage } from "@inertiajs/vue3"; 
import { ref, computed } from 'vue';

const props = defineProps({
    users: Array,
    programs: Array
})

const roleLabels = { super_admin: 'Super Admin', admin: 'Admin', staff: 'Staf', tenant: 'Tenant', user: 'Pengguna' };
const roles = ['super_admin', 'admin', 'staff', 'tenant', 'user'];
const assignableRoles = ['admin', 'staff', 'user'];
const page = usePage();
const activeTab = ref('user');
const isModalOpen = ref(false);
const isCreateModalOpen = ref(false);
const isDeleteModalOpen = ref(false);
const searchQuery = ref('');
const showCreatePassword = ref(false);

const form = useForm({
    id: null,
    name: '', 
    email: '', 
    role: '',
});
const createForm = useForm({
    name: '',
    email: '',
    role: 'staff',
    password: '',
    password_confirmation: '',
});


const filteredUsers = computed(() => {

    let data = props.users.filter(u => u.role === activeTab.value);
    if (searchQuery.value) {
        data = data.filter(u => 
            u.name.toLowerCase().includes(searchQuery.value.toLowerCase()) || 
            u.email.toLowerCase().includes(searchQuery.value.toLowerCase())
        );
    }
    return data;
});
const roleCounts = computed(() => Object.fromEntries(roles.map(role => [role, props.users.filter(user => user.role === role).length])));



const openEditModal = (user) => {

    form.id = user.id;
    form.name = user.name;
    form.email = user.email;
    form.clearErrors();
    form.role = user.role;
    isModalOpen.value = true;
};

const updateUser = () => {
    if (form.processing) return;

    form.patch(route('admin.updateRole', form.id), {
        onSuccess: () => {
            isModalOpen.value = false;
            activeTab.value = form.role;
            form.reset();
        },
        onFinish: () => {

        },
    });
};

const openCreateModal = () => {
    createForm.reset();
    createForm.clearErrors();
    createForm.role = 'staff';
    showCreatePassword.value = false;
    isCreateModalOpen.value = true;
};

const createUser = () => {
    if (createForm.processing) return;
    createForm.post(route('admin.users.store'), {
        onSuccess: () => {
            activeTab.value = createForm.role;
            isCreateModalOpen.value = false;
            createForm.reset();
        },
    });
};

const selectedUser = ref(null);
const openDeleteModal = (user) => {
    selectedUser.value = user;
    isDeleteModalOpen.value = true;
};

const confirmDelete = () => {
    if (form.processing) return;
    if (!selectedUser.value) return;

    form.delete(route('admin.deleteUser', selectedUser.value.id), {
        onSuccess: () => {
            isDeleteModalOpen.value = false;
            selectedUser.value = null;
        },
        onFinish: () => {
        },
    });
};

const getProgramName = (id) => {
    return props.programs
        .find(p => Number(p.id) === Number(id))
        ?.nama_program ?? 'Belum memilih program';
};

const canManage = (user) => user.id !== page.props.auth.user?.id && !['super_admin', 'tenant'].includes(user.role);
const protectedReason = (user) => {
    if (user.id === page.props.auth.user?.id) return 'Akun aktif';
    if (user.role === 'super_admin') return 'Dikelola sistem';
    if (user.role === 'tenant') return 'Dari pendaftaran';
    return '';
};

const roleBadgeStyle = (role) => {
    const base = "inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold capitalize ";
    const colors = {
        super_admin: 'bg-amber-100 text-amber-800',
        admin: 'bg-rose-100 text-rose-700',
        staff: 'bg-indigo-100 text-indigo-700',
        tenant: 'bg-violet-100 text-violet-700', // Diubah ke Violet
        user: 'bg-slate-100 text-slate-700'
    };
    return colors[role] ? base + colors[role] : base + colors.user;
};

const roleDotStyle = (role) => {
    const colors = {
        super_admin: 'bg-amber-500',
        admin: 'bg-rose-500',
        staff: 'bg-indigo-500',
        tenant: 'bg-violet-500', // Diubah ke Violet
        user: 'bg-slate-500'
    };
    return colors[role] || 'bg-slate-500';
};
</script>

<template>
    <Head title="Manajemen Pengguna" />
    <AuthenticatedLayout>
        <main class="min-h-screen bg-slate-50 px-4 py-6 sm:px-8 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6">
                <section class="overflow-hidden rounded-3xl bg-gradient-to-br from-slate-950 via-indigo-950 to-indigo-800 text-white shadow-xl">
                    <div class="flex flex-col gap-6 p-6 sm:p-8 lg:flex-row lg:items-end lg:justify-between">
                        <div class="max-w-2xl">
                            <p class="text-xs font-bold uppercase tracking-[0.18em] text-indigo-200">Kontrol akses sistem</p>
                            <h1 class="mt-2 text-2xl font-black sm:text-3xl">Manajemen Pengguna</h1>
                            <p class="mt-3 text-sm leading-6 text-indigo-100">Buat akun Admin dan Staf, perbarui hak akses, serta pantau seluruh akun yang terhubung dengan program inkubasi.</p>
                        </div>
                        <button type="button" @click="openCreateModal" class="inline-flex items-center justify-center gap-2 rounded-xl bg-white px-5 py-3 text-sm font-black text-indigo-900 shadow-sm transition hover:bg-indigo-50 focus:outline-none focus:ring-2 focus:ring-white focus:ring-offset-2 focus:ring-offset-indigo-900"><span class="text-xl leading-none" aria-hidden="true">+</span> Buat Admin / Staf</button>
                    </div>
                </section>

                <section class="rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:flex sm:items-start sm:gap-3">
                    <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-amber-100 font-black text-amber-700" aria-hidden="true">!</div>
                    <div class="mt-2 text-sm leading-6 text-amber-950 sm:mt-0"><p class="font-black">Aturan pengelolaan role</p><p>Super Admin dibuat melalui sistem. Admin dan Staf dapat dibuat di halaman ini. Tenant hanya terbentuk ketika pendaftaran program diterima.</p></div>
                </section>

                <section class="overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-4 border-b border-slate-100 p-5 sm:flex-row sm:items-center sm:justify-between sm:p-6">
                        <div><h2 class="text-lg font-black text-slate-900">Daftar {{ roleLabels[activeTab] }}</h2><p class="mt-1 text-sm text-slate-500">{{ filteredUsers.length }} akun ditampilkan</p></div>
                        <div class="relative w-full sm:w-80"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" class="pointer-events-none absolute left-3 top-1/2 h-5 w-5 -translate-y-1/2 text-slate-400"><circle cx="11" cy="11" r="7"/><path d="m16 16 4 4"/></svg><input v-model="searchQuery" type="search" placeholder="Cari nama atau email" class="w-full rounded-xl border-slate-200 py-3 pl-10 pr-4 text-sm" /></div>
                    </div>

                    <div class="flex max-w-full gap-1 overflow-x-auto border-b border-slate-100 bg-slate-50/70 px-4 pt-3">
                        <button v-for="role in roles" :key="role" type="button" @click="activeTab = role" class="flex shrink-0 items-center gap-2 rounded-t-xl px-4 py-3 text-sm font-bold transition" :class="activeTab === role ? 'bg-white text-indigo-700 shadow-[0_-1px_0_0_rgba(226,232,240,1)]' : 'text-slate-500 hover:text-slate-800'">
                            <span>{{ roleLabels[role] }}</span>
                            <span class="inline-flex min-w-6 items-center justify-center rounded-full px-2 py-0.5 text-xs" :class="activeTab === role ? 'bg-indigo-100 text-indigo-700' : 'bg-slate-200 text-slate-600'">{{ roleCounts[role] }}</span>
                        </button>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full min-w-[760px] text-left text-sm">
                            <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500"><tr><th class="px-6 py-4">Pengguna</th><th class="px-6 py-4">Email</th><th v-if="activeTab === 'tenant'" class="px-6 py-4">Program</th><th class="px-6 py-4">Role</th><th class="px-6 py-4 text-right">Tindakan</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr v-if="!filteredUsers.length"><td :colspan="activeTab === 'tenant' ? 5 : 4" class="px-6 py-14 text-center"><div class="mx-auto flex h-12 w-12 items-center justify-center rounded-full bg-slate-100 text-xl text-slate-400">○</div><p class="mt-3 font-bold text-slate-700">Belum ada akun</p><p class="mt-1 text-sm text-slate-500">Tidak ada akun yang sesuai dengan kategori atau pencarian ini.</p></td></tr>
                                <tr v-for="user in filteredUsers" :key="user.id" class="transition hover:bg-indigo-50/30">
                                    <td class="px-6 py-4"><div class="flex items-center gap-3"><div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 font-black text-white">{{ user.name.charAt(0).toUpperCase() }}</div><div><p class="font-bold text-slate-800">{{ user.name }}</p><p v-if="user.id === page.props.auth.user?.id" class="mt-0.5 text-xs text-indigo-600">Akun yang sedang digunakan</p></div></div></td>
                                    <td class="px-6 py-4 text-slate-600">{{ user.email }}</td>
                                    <td v-if="activeTab === 'tenant'" class="px-6 py-4 text-slate-600">{{ getProgramName(user.tenant?.inkubis_program_id) }}</td>
                                    <td class="px-6 py-4"><span :class="roleBadgeStyle(user.role)"><span class="mr-2 h-1.5 w-1.5 rounded-full" :class="roleDotStyle(user.role)"></span>{{ roleLabels[user.role] }}</span></td>
                                    <td class="px-6 py-4"><div class="flex items-center justify-end gap-1"><button v-if="canManage(user)" type="button" @click="openEditModal(user)" class="rounded-lg px-3 py-2 font-bold text-indigo-700 hover:bg-indigo-50">Ubah</button><button v-if="canManage(user)" type="button" @click="openDeleteModal(user)" class="rounded-lg px-3 py-2 font-bold text-red-700 hover:bg-red-50">Hapus</button><span v-if="!canManage(user)" class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-500">{{ protectedReason(user) }}</span></div></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </main>

        <Modal :show="isCreateModalOpen" max-width="lg" :closeable="!createForm.processing" @close="isCreateModalOpen = false">
            <form @submit.prevent="createUser">
                <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Akun internal</p><h2 class="mt-1 text-xl font-black text-slate-900">Buat Admin atau Staf</h2><p class="mt-1 text-sm text-slate-500">Akun dapat langsung digunakan untuk masuk setelah berhasil dibuat.</p></div>
                <div class="space-y-5 p-6">
                    <div><label for="create-name" class="block text-sm font-bold text-slate-700">Nama lengkap</label><input id="create-name" v-model="createForm.name" required maxlength="255" autofocus placeholder="Nama pegawai" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="createForm.errors.name" /></div>
                    <div><label for="create-email" class="block text-sm font-bold text-slate-700">Email</label><input id="create-email" v-model="createForm.email" required type="email" maxlength="255" autocomplete="off" placeholder="nama@instansi.go.id" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="createForm.errors.email" /></div>
                    <fieldset><legend class="text-sm font-bold text-slate-700">Role akun</legend><div class="mt-2 grid grid-cols-2 gap-3"><button v-for="role in ['admin', 'staff']" :key="role" type="button" @click="createForm.role = role" class="rounded-xl border-2 px-4 py-3 text-left transition" :class="createForm.role === role ? 'border-indigo-500 bg-indigo-50 text-indigo-800' : 'border-slate-200 text-slate-600 hover:border-slate-300'"><span class="block text-sm font-black">{{ roleLabels[role] }}</span><span class="mt-1 block text-xs">{{ role === 'admin' ? 'Kelola program dan pendaftaran' : 'Dampingi tenant dan validasi dokumen' }}</span></button></div><InputError :message="createForm.errors.role" /></fieldset>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <div><label for="create-password" class="block text-sm font-bold text-slate-700">Password awal</label><input id="create-password" v-model="createForm.password" required :type="showCreatePassword ? 'text' : 'password'" autocomplete="new-password" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="createForm.errors.password" /></div>
                        <div><label for="create-password-confirmation" class="block text-sm font-bold text-slate-700">Ulangi password</label><input id="create-password-confirmation" v-model="createForm.password_confirmation" required :type="showCreatePassword ? 'text' : 'password'" autocomplete="new-password" class="mt-2 w-full rounded-xl border-slate-200" /></div>
                    </div>
                    <label class="flex items-center gap-2 text-sm text-slate-600"><input v-model="showCreatePassword" type="checkbox" class="rounded border-slate-300 text-indigo-600" /> Tampilkan password</label>
                    <p class="rounded-xl bg-amber-50 px-4 py-3 text-xs leading-5 text-amber-900">Gunakan minimal 8 karakter. Sampaikan password awal melalui saluran yang aman dan minta pengguna segera menggantinya.</p>
                </div>
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end"><button type="button" :disabled="createForm.processing" @click="isCreateModalOpen = false" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-slate-700">Batal</button><button :disabled="createForm.processing" class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-black text-white hover:bg-indigo-800 disabled:opacity-50">{{ createForm.processing ? 'Membuat akun...' : 'Buat akun' }}</button></div>
            </form>
        </Modal>

        <Modal :show="isModalOpen" max-width="lg" :closeable="!form.processing" @close="isModalOpen = false">
            <form @submit.prevent="updateUser">
                <div class="border-b border-slate-100 px-6 py-5"><p class="text-xs font-bold uppercase tracking-[0.16em] text-indigo-600">Perbarui akun</p><h2 class="mt-1 text-xl font-black text-slate-900">Ubah data pengguna</h2><p class="mt-1 text-sm text-slate-500">Perubahan role akan berlaku pada login berikutnya.</p></div>
                <div class="space-y-5 p-6">
                    <div><label for="edit-name" class="block text-sm font-bold text-slate-700">Nama lengkap</label><input id="edit-name" v-model="form.name" required maxlength="255" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="form.errors.name" /></div>
                    <div><label for="edit-email" class="block text-sm font-bold text-slate-700">Email</label><input id="edit-email" v-model="form.email" required type="email" maxlength="255" class="mt-2 w-full rounded-xl border-slate-200" /><InputError :message="form.errors.email" /></div>
                    <fieldset><legend class="text-sm font-bold text-slate-700">Role</legend><p class="mt-1 text-xs text-slate-500">Tenant hanya dapat dibentuk melalui penerimaan pendaftaran.</p><div class="mt-3 grid grid-cols-3 gap-2"><button v-for="role in assignableRoles" :key="role" type="button" @click="form.role = role" class="rounded-xl border-2 px-3 py-3 text-sm font-bold transition" :class="form.role === role ? 'border-indigo-500 bg-indigo-50 text-indigo-800' : 'border-slate-200 text-slate-500'">{{ roleLabels[role] }}</button></div><InputError :message="form.errors.role" /></fieldset>
                </div>
                <div class="flex flex-col-reverse gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:flex-row sm:justify-end"><button type="button" :disabled="form.processing" @click="isModalOpen = false" class="rounded-xl border border-slate-300 bg-white px-5 py-2.5 text-sm font-bold text-slate-700">Batal</button><button :disabled="form.processing" class="rounded-xl bg-indigo-700 px-5 py-2.5 text-sm font-black text-white hover:bg-indigo-800 disabled:opacity-50">{{ form.processing ? 'Menyimpan...' : 'Simpan perubahan' }}</button></div>
            </form>
        </Modal>

        <ConfirmDialog :show="isDeleteModalOpen" title="Hapus akun pengguna?" :message="`Akun ${selectedUser?.name || ''} akan dihapus permanen. Akun yang masih terkait dengan program tidak dapat dihapus.`" action="Hapus Akun" :processing="form.processing" @close="isDeleteModalOpen = false" @confirm="confirmDelete"><InputError :message="form.errors.user" /></ConfirmDialog>
    </AuthenticatedLayout>
</template>
